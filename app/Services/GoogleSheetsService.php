<?php

namespace App\Services;

use App\Models\DispatchLoad;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\ValueRange;
use RuntimeException;

class GoogleSheetsService
{
    public const HEADERS = [
        'app_id', 'work_day', 'sequence', 'driver', 'company', 'load_number', 'invoice_number',
        'status', 'pickup', 'delivery', 'amount', 'remarks_amount', 'notes', 'applied_for_payment', 'invoice_status',
    ];

    public function isConfigured(): bool
    {
        $id = config('services.google_sheets.spreadsheet_id');
        $path = $this->credentialPath();
        return filled($id) && $path && is_file($path);
    }

    public function spreadsheetUrl(): ?string
    {
        $url = config('services.google_sheets.url');
        if (filled($url)) return $url;
        $id = config('services.google_sheets.spreadsheet_id');
        return filled($id) ? 'https://docs.google.com/spreadsheets/d/'.$id.'/edit' : null;
    }

    public function import(DispatchImportService $importer): array
    {
        $service = $this->service();
        $response = $service->spreadsheets_values->get(
            config('services.google_sheets.spreadsheet_id'),
            config('services.google_sheets.range', 'Dispatch!A1:O'),
        );
        return $importer->importRows($response->getValues() ?? []);
    }

    public function exportAll(): int
    {
        $service = $this->service();
        $loads = DispatchLoad::query()->orderBy('work_day')->orderBy('sequence')->orderBy('id')->get();
        $values = [self::HEADERS];
        foreach ($loads as $load) {
            $values[] = [
                (string) $load->id,
                $load->work_day?->format('Y-m-d') ?? '',
                (string) $load->sequence,
                (string) $load->driver,
                (string) $load->company,
                (string) $load->load_number,
                (string) $load->invoice_number,
                (string) $load->status,
                (string) $load->pickup,
                (string) $load->delivery,
                (string) $load->amount,
                (string) $load->remarks_amount,
                (string) $load->notes,
                $load->applied_for_payment ? 'TRUE' : 'FALSE',
                (string) $load->invoice_status,
            ];
        }

        $spreadsheetId = config('services.google_sheets.spreadsheet_id');
        $range = config('services.google_sheets.range', 'Dispatch!A1:O');
        $service->spreadsheets_values->clear($spreadsheetId, $range, new ClearValuesRequest());
        $service->spreadsheets_values->update(
            $spreadsheetId,
            $range,
            new ValueRange(['values' => $values]),
            ['valueInputOption' => 'RAW'],
        );

        return $loads->count();
    }

    private function service(): Sheets
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Google Sheets is not configured. Add the spreadsheet ID and service-account JSON path in .env first.');
        }

        $client = new Client();
        $client->setApplicationName('Rosewell Logistics Dispatch Portal');
        $client->setAuthConfig($this->credentialPath());
        $client->setScopes([Sheets::SPREADSHEETS]);

        return new Sheets($client);
    }

    private function credentialPath(): ?string
    {
        $path = config('services.google_sheets.credentials');
        if (!$path) return null;
        return str_starts_with($path, DIRECTORY_SEPARATOR) ? $path : base_path($path);
    }
}
