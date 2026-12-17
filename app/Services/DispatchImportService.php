<?php

namespace App\Services;

use App\Models\DispatchLoad;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;
use Throwable;

class DispatchImportService
{
    /** Import rows, updating existing records instead of duplicating the same load on re-import. */
    public function importRows(array $rows): array
    {
        $day = now()->toDateString();
        $headers = null;
        $added = $updated = $skipped = 0;
        $seenLoadKeys = [];

        DB::transaction(function () use ($rows, &$day, &$headers, &$added, &$updated, &$skipped, &$seenLoadKeys): void {
            // Preload existing records once. The supplied workbook contains more than 13,000
            // rows; matching each row with separate SELECT queries would make imports needlessly slow.
            $byId = [];
            $byLoadKey = [];
            $byInvoiceKey = [];
            $bySequenceKey = [];
            foreach (DispatchLoad::withTrashed()->get() as $existingLoad) {
                $byId[$existingLoad->id] = $existingLoad;
                $key = $this->loadIdentityKey($existingLoad->load_number);
                if ($key !== null) $byLoadKey[$key] = $existingLoad;
                $key = $this->invoiceIdentityKey($existingLoad->work_day?->format('Y-m-d'), $existingLoad->invoice_number, $existingLoad->driver);
                if ($key !== null) $byInvoiceKey[$key] = $existingLoad;
                $key = $this->sequenceIdentityKey($existingLoad->work_day?->format('Y-m-d'), $existingLoad->sequence, $existingLoad->company, $existingLoad->driver);
                if ($key !== null) $bySequenceKey[$key] = $existingLoad;
            }

            foreach ($rows as $row) {
                if (!is_array($row)) { $skipped++; continue; }
                $cells = array_map(fn ($cell) => is_scalar($cell) ? trim((string) $cell) : '', array_values($row));
                if (!array_filter($cells, fn ($cell) => $cell !== '')) continue;
                $joined = implode(' ', $cells);

                if (preg_match('/WORK\s+(\d{1,2})-(\d{1,2})-(\d{4})/i', $joined, $workDay)) {
                    $day = Carbon::createFromFormat('!d-m-Y', $workDay[1].'-'.$workDay[2].'-'.$workDay[3])->toDateString();
                    $headers = null;
                    continue;
                }

                // Section captions in the historical workbook supply the date for nearby rows.
                if (preg_match('/\bInvoice\s+(?:for|of)\s+(.+)$/i', $joined, $sectionDate)) {
                    $day = $this->normalizeDay($sectionDate[1]) ?: $day;
                    continue;
                }

                if ($this->looksLikeHeader($cells)) {
                    $headers = $this->headerMap($cells);
                    // Rosewell's Sales sheet has a blank A1; actual headings begin in B1.
                    if (!isset($headers['work_day']) && isset($headers['sequence'])) $headers['work_day'] = 0;
                    continue;
                }

                $dateIndex = $headers['work_day'] ?? 0;
                $day = $this->normalizeDay($cells[$dateIndex] ?? null) ?: $day;
                $data = $headers ? $this->fromHeader($cells, $headers, $day) : $this->fromLegacyRow($cells, $day);
                if (!$data || $this->isSectionOrSummary($data) || (!filled($data['company'] ?? null) && !filled($data['load_number'] ?? null))) {
                    $skipped++;
                    continue;
                }

                $targetDay = $this->normalizeDay($data['work_day'] ?? null) ?: $day;
                $data['work_day'] = $targetDay;
                $appId = isset($data['_app_id']) && ctype_digit((string) $data['_app_id']) ? (int) $data['_app_id'] : null;
                $invoiceStatusHint = $data['_invoice_status_hint'] ?? null;
                unset($data['_app_id'], $data['_invoice_status_hint']);

                // Blank invoice fields in a workbook must not erase data entered in the portal.
                foreach (['invoice_number', 'notes'] as $field) {
                    if (array_key_exists($field, $data) && !filled($data[$field])) unset($data[$field]);
                }

                // A repeated load number inside one uploaded workbook is a duplicate row.
                // Keep the first occurrence for the active dispatch board and archive the
                // skipped row's parsed values for later review instead of overwriting it.
                $key = $this->loadIdentityKey($data['load_number'] ?? null);
                if ($key !== null && isset($seenLoadKeys[$key])) {
                    DB::table('dispatch_load_duplicate_archives')->insert([
                        'original_load_id' => null,
                        'load_number' => $data['load_number'] ?? null,
                        'record_data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                        'archive_reason' => 'Duplicate load number row skipped during import',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $skipped++;
                    continue;
                }
                if ($key !== null) $seenLoadKeys[$key] = true;

                // A load number identifies the same freight load globally. It must not
                // become a second record simply because a date or driver changed.
                $existing = $key !== null ? ($byLoadKey[$key] ?? null) : null;
                if (!$existing && $appId) $existing = $byId[$appId] ?? null;
                $key = $this->invoiceIdentityKey($targetDay, $data['invoice_number'] ?? null, $data['driver'] ?? '');
                if (!$existing && $key !== null) $existing = $byInvoiceKey[$key] ?? null;
                $key = $this->sequenceIdentityKey($targetDay, $data['sequence'] ?? null, $data['company'] ?? null, $data['driver'] ?? '');
                if (!$existing && $key !== null && !filled($data['load_number'] ?? null) && !filled($data['invoice_number'] ?? null)) {
                    $existing = $bySequenceKey[$key] ?? null;
                }

                if ($existing) {
                    if ($existing->trashed()) $existing->restore();
                    if (!array_key_exists('applied_for_payment', $data)) $data['applied_for_payment'] = $existing->applied_for_payment;
                    if (!array_key_exists('invoice_status', $data)) $data['invoice_status'] = $existing->invoice_status;
                    $existing->fill($data)->save();
                    $record = $existing;
                    $updated++;
                } else {
                    $data['invoice_status'] = $data['invoice_status'] ?? $invoiceStatusHint ?? 'Not invoiced';
                    if (!in_array($data['invoice_status'], DispatchLoad::INVOICE_STATUSES, true)) $data['invoice_status'] = 'Not invoiced';
                    $record = DispatchLoad::create($data);
                    $added++;
                }

                // Make newly imported rows available to the in-memory matcher too.
                $byId[$record->id] = $record;
                $key = $this->loadIdentityKey($record->load_number);
                if ($key !== null) $byLoadKey[$key] = $record;
                $key = $this->invoiceIdentityKey($record->work_day?->format('Y-m-d'), $record->invoice_number, $record->driver);
                if ($key !== null) $byInvoiceKey[$key] = $record;
                $key = $this->sequenceIdentityKey($record->work_day?->format('Y-m-d'), $record->sequence, $record->company, $record->driver);
                if ($key !== null) $bySequenceKey[$key] = $record;
            }
        });

        return compact('added', 'updated', 'skipped');
    }

    private function loadIdentityKey(mixed $loadNumber): ?string
    {
        return DispatchLoad::normalizeLoadNumberKey($loadNumber);
    }

    private function invoiceIdentityKey(?string $day, mixed $invoiceNumber, mixed $driver): ?string
    {
        if (!filled($day) || !filled($invoiceNumber)) return null;
        return implode('|', [$day, mb_strtoupper(trim((string) $driver)), mb_strtoupper(trim((string) $invoiceNumber))]);
    }

    private function sequenceIdentityKey(?string $day, mixed $sequence, mixed $company, mixed $driver): ?string
    {
        if (!filled($day) || !filled($sequence) || !filled($company)) return null;
        return implode('|', [$day, mb_strtoupper(trim((string) $driver)), mb_strtoupper(trim((string) $sequence)), mb_strtoupper(trim((string) $company))]);
    }

    public function readUploadedFile(string $path, string $extension): array
    {
        $extension = strtolower($extension);
        if ($extension === 'csv' || $extension === 'txt') {
            $rows = [];
            $handle = fopen($path, 'rb');
            if (!$handle) throw new RuntimeException('Unable to read the uploaded file.');
            while (($row = fgetcsv($handle)) !== false) $rows[] = $row;
            fclose($handle);
            return $rows;
        }

        if (!in_array($extension, ['xlsx', 'xls', 'ods'], true)) {
            throw new RuntimeException('Please upload an XLSX, XLS, ODS or CSV spreadsheet.');
        }

        $reader = IOFactory::createReaderForFile($path);
        $sheetNames = $reader->listWorksheetNames($path);
        $salesSheetFound = in_array('Sales', $sheetNames, true);
        if ($salesSheetFound) {
            // The attached Rosewell workbook has separate non-dispatch worksheets. Import Sales only.
            $reader->setLoadSheetsOnly(['Sales']);
        } elseif (count($sheetNames) > 1) {
            // For any other multi-sheet file, avoid combining unrelated worksheets.
            $reader->setLoadSheetsOnly([$sheetNames[0]]);
        }

        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $sheet = $salesSheetFound ? $spreadsheet->getSheetByName('Sales') : $spreadsheet->getSheet(0);
        if (!$sheet) {
            $spreadsheet->disconnectWorksheets();
            throw new RuntimeException('The workbook does not contain a readable worksheet.');
        }

        // Raw values are important here: dates must remain Excel serials so they can be converted reliably.
        $rows = $sheet->toArray('', false, false, false);
        $spreadsheet->disconnectWorksheets();
        return $rows;
    }

    private function looksLikeHeader(array $cells): bool
    {
        $text = implode('|', array_map(fn ($cell) => $this->normalizeHeader((string) $cell), $cells));
        return (str_contains($text, 'driver') && str_contains($text, 'company'))
            || (str_contains($text, 'loadnumber') && str_contains($text, 'workday'));
    }

    private function headerMap(array $cells): array
    {
        $aliases = [
            'app_id' => ['appid', 'id'],
            'work_day' => ['workday', 'day', 'date'],
            'sequence' => ['sequence', 'sn', 'number', 'no'],
            'driver' => ['driver', 'drivertrucker'],
            'company' => ['company', 'companyname', 'customer', 'broker'],
            'load_number' => ['loadnumber', 'loadno', 'load'],
            'invoice_number' => ['invoicenumber', 'invoiceno', 'invoice'],
            'status' => ['status', 'loadstatus'],
            'pickup' => ['pickup', 'pickupfrom', 'origincity', 'from'],
            'delivery' => ['delivery', 'deliveryto', 'destination', 'to'],
            'amount' => ['amount', 'amountcad', 'rate', 'revenue'],
            'remarks_amount' => ['remarksamount', 'payamount', 'pay'],
            'notes' => ['remarks', 'comments', 'notes', 'paymentremarks', 'comment'],
            'applied_for_payment' => ['appliedforpayment', 'paymentapplied', 'applied', 'paidflag'],
            'invoice_status' => ['invoicestatus', 'invoicestate'],
        ];

        $map = [];
        foreach ($cells as $index => $cell) {
            $key = $this->normalizeHeader((string) $cell);
            foreach ($aliases as $field => $names) {
                if ($key !== '' && in_array($key, $names, true)) $map[$field] = $index;
            }
        }
        return $map;
    }

    private function normalizeHeader(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim($value))) ?? '';
    }

    private function fromHeader(array $cells, array $map, string $day): ?array
    {
        $get = function (string $field, mixed $default = '') use ($cells, $map): mixed {
            return isset($map[$field]) ? ($cells[$map[$field]] ?? $default) : $default;
        };

        $invoiceNumber = $this->identifier($get('invoice_number'));
        $notes = trim((string) $get('notes'));
        $data = [
            '_app_id' => $get('app_id'),
            'work_day' => $this->normalizeDay($get('work_day')) ?: $day,
            'sequence' => $this->identifier($get('sequence')),
            'driver' => trim((string) $get('driver')),
            'company' => trim((string) $get('company')),
            'load_number' => $this->identifier($get('load_number')),
            'invoice_number' => $invoiceNumber,
            'pickup' => trim((string) $get('pickup')),
            'delivery' => trim((string) $get('delivery')),
            'amount' => $this->number($get('amount')),
            'remarks_amount' => $this->number($get('remarks_amount')),
            'notes' => $notes,
        ];

        if (isset($map['status'])) {
            $data['status'] = trim((string) $get('status')) ?: 'Pending';
        }

        $invoiceStatus = trim((string) $get('invoice_status'));
        if (isset($map['invoice_status']) && in_array($invoiceStatus, DispatchLoad::INVOICE_STATUSES, true)) {
            $data['invoice_status'] = $invoiceStatus;
        } else {
            // Only used for a brand-new row; an existing portal status is preserved on re-import.
            $data['_invoice_status_hint'] = $this->inferInvoiceStatus($invoiceNumber, $notes);
        }

        if (isset($map['applied_for_payment'])) {
            $data['applied_for_payment'] = $this->boolean($get('applied_for_payment'));
        }
        return $data;
    }

    private function fromLegacyRow(array $cells, string $day): ?array
    {
        // The provided HTML parser expects column A to be a grouping/blank column,
        // followed by SN, Driver, Company, Load no., Status, Pickup, Delivery, Amount, Remarks, Paid.
        $offset = count($cells) >= 11 ? 1 : 0;
        $slice = array_slice(array_pad($cells, $offset + 12, ''), $offset);
        if (strtoupper($slice[0] ?? '') === 'SN' || strtolower($slice[1] ?? '') === 'driver') return null;

        $data = [
            'work_day' => $day,
            'sequence' => $slice[0] ?? '',
            'driver' => $slice[1] ?? '',
            'company' => $slice[2] ?? '',
            'load_number' => $slice[3] ?? '',
            'status' => ($slice[4] ?? '') !== '' ? $slice[4] : 'Pending',
            'pickup' => $slice[5] ?? '',
            'delivery' => $slice[6] ?? '',
            'amount' => $this->number($slice[7] ?? ''),
            'remarks_amount' => $this->number($slice[8] ?? ''),
        ];
        if (trim((string) ($slice[9] ?? '')) !== '') {
            $data['applied_for_payment'] = $this->boolean($slice[9]);
        }
        if (trim((string) ($slice[10] ?? '')) !== '') {
            $data['invoice_status'] = trim((string) $slice[10]);
        }
        return $data;
    }

    private function isSectionOrSummary(array $data): bool
    {
        $label = trim((string) ($data['company'] ?? '')).' '.trim((string) ($data['load_number'] ?? ''));
        if (preg_match('/\binvoice\s+(?:for|of)\b/i', $label) === 1) return true;
        return preg_match('/^\s*(?:sub\s*total|grand\s+total|week\s+total|total)\s*$/i', $label) === 1;
    }

    private function normalizeDay(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') return null;
        $text = trim((string) $value);

        // Excel stores dates as serial numbers. Reject obvious bad serials and dates far beyond this report.
        if (is_numeric($text)) {
            $serial = (float) $text;
            $maxSerial = ExcelDate::PHPToExcel(now()->addDays(31));
            if ($serial < 40000 || $serial > $maxSerial) return null;
            try { return ExcelDate::excelToDateTimeObject($serial)->format('Y-m-d'); }
            catch (Throwable) { return null; }
        }

        // The supplied Sales tab contains a handful of common month-name typos.
        $text = str_ireplace(['Setember', 'Novemebr', 'Novemeber', 'Augus'], ['September', 'November', 'November', 'August'], $text);
        $text = preg_replace('/\bSept\b/i', 'September', $text) ?? $text;
        $text = preg_replace('/\b(\d{1,2})(st|nd|rd|th)\b/i', '$1', $text) ?? $text;
        $text = preg_replace('/\b(October|November|December)\s*[,.]\s*(\d{1,2})\b/i', '$1 $2', $text) ?? $text;
        $text = preg_replace('/\b(October|November|December)\s+(\d{1,2})\.(\d{4})\b/i', '$1 $2, $3', $text) ?? $text;

        try {
            $date = Carbon::parse($text);
            if ($date->year < 2000 || $date->greaterThan(now()->addDays(31)->endOfDay())) return null;
            return $date->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function identifier(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));
        return preg_match('/^\d+\.0+$/', $text) ? (preg_replace('/\.0+$/', '', $text) ?? $text) : $text;
    }

    private function inferInvoiceStatus(string $invoiceNumber, string $notes): string
    {
        if (preg_match('/payment\s+received|paid\s+in\s+full|invoice\s+paid/i', $notes)) return 'Paid';
        if ($invoiceNumber !== '' && !preg_match('/\bno\s+invoice\b/i', $invoiceNumber)) return 'Sent';
        return 'Not invoiced';
    }

    private function number(mixed $value): float
    {
        $value = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function boolean(mixed $value): bool
    {
        $text = strtolower(trim((string) $value));
        return $text !== '' && (in_array($text, ['1', 'true', 'yes', 'y', 'paid', 'applied', 'x'], true) || str_contains($text, 'rev done') || str_contains($text, 'applied'));
    }
}
