<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->string('load_number_key', 100)->nullable();
        });

        // Keep a full snapshot of any pre-existing duplicate rows before consolidating them.
        if (!Schema::hasTable('dispatch_load_duplicate_archives')) {
            Schema::create('dispatch_load_duplicate_archives', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('original_load_id')->nullable()->index();
                $table->string('load_number', 100)->nullable()->index();
                $table->json('record_data');
                $table->string('archive_reason', 160)->default('Duplicate load number consolidated');
                $table->timestamps();
            });
        }

        $normalize = static function ($value): ?string {
            $text = trim((string) ($value ?? ''));
            $text = preg_replace('/\s+/u', '', $text) ?? $text;
            $text = mb_strtoupper($text, 'UTF-8');
            return $text === '' ? null : $text;
        };

        $groups = [];
        foreach (DB::table('dispatch_loads')->orderBy('id')->get() as $record) {
            $key = $normalize($record->load_number);
            if ($key !== null) $groups[$key][] = $record;
        }

        $now = now();
        foreach ($groups as $key => $records) {
            if (count($records) === 1) {
                DB::table('dispatch_loads')->where('id', $records[0]->id)->update(['load_number_key' => $key]);
                continue;
            }

            // Prefer an active, information-rich row. Ties keep the oldest record ID.
            $completeness = static function ($record): int {
                $score = 0;
                foreach (['sequence', 'driver', 'company', 'invoice_number', 'pickup', 'delivery', 'notes'] as $field) {
                    if (trim((string) ($record->{$field} ?? '')) !== '') $score++;
                }
                if ((float) ($record->amount ?? 0) > 0) $score++;
                if ((float) ($record->remarks_amount ?? 0) > 0) $score++;
                if (strtolower(trim((string) ($record->status ?? ''))) !== 'pending') $score++;
                return $score;
            };

            usort($records, static function ($left, $right) use ($completeness): int {
                $leftActive = empty($left->deleted_at) ? 1 : 0;
                $rightActive = empty($right->deleted_at) ? 1 : 0;
                if ($leftActive !== $rightActive) return $rightActive <=> $leftActive;
                $scoreCompare = $completeness($right) <=> $completeness($left);
                if ($scoreCompare !== 0) return $scoreCompare;
                // When records are otherwise equivalent, retain the most recent dated entry.
                $dateCompare = strcmp((string) ($right->work_day ?? ''), (string) ($left->work_day ?? ''));
                if ($dateCompare !== 0) return $dateCompare;
                $updatedCompare = strcmp((string) ($right->updated_at ?? ''), (string) ($left->updated_at ?? ''));
                if ($updatedCompare !== 0) return $updatedCompare;
                return $right->id <=> $left->id;
            });

            $keeper = $records[0];
            $duplicates = array_slice($records, 1);
            $merged = (array) $keeper;
            $isBlank = static fn ($value): bool => $value === null || trim((string) $value) === '';

            // Fill gaps in the keeper from archived duplicates without overwriting good values.
            foreach (['sequence', 'driver', 'company', 'invoice_number', 'pickup', 'delivery', 'quote_request_id'] as $field) {
                if ($isBlank($merged[$field] ?? null)) {
                    foreach ($duplicates as $duplicate) {
                        if (!$isBlank($duplicate->{$field} ?? null)) {
                            $merged[$field] = $duplicate->{$field};
                            break;
                        }
                    }
                }
            }

            foreach (['amount', 'remarks_amount'] as $field) {
                if ((float) ($merged[$field] ?? 0) <= 0) {
                    foreach ($duplicates as $duplicate) {
                        if ((float) ($duplicate->{$field} ?? 0) > 0) {
                            $merged[$field] = $duplicate->{$field};
                            break;
                        }
                    }
                }
            }

            if (strtolower(trim((string) ($merged['status'] ?? ''))) === '' || strtolower(trim((string) ($merged['status'] ?? ''))) === 'pending') {
                foreach ($duplicates as $duplicate) {
                    $candidate = trim((string) ($duplicate->status ?? ''));
                    if ($candidate !== '' && strtolower($candidate) !== 'pending') {
                        $merged['status'] = $candidate;
                        break;
                    }
                }
            }

            $merged['applied_for_payment'] = (int) ((bool) ($keeper->applied_for_payment ?? false)
                || collect($duplicates)->contains(fn ($duplicate) => (bool) ($duplicate->applied_for_payment ?? false)));

            $invoiceStatusRank = [
                'void' => 0,
                'not invoiced' => 1,
                'draft' => 2,
                'sent' => 3,
                'overdue' => 4,
                'disputed' => 5,
                'paid' => 6,
            ];
            $bestInvoiceStatus = (string) ($keeper->invoice_status ?? 'Not invoiced');
            foreach ($duplicates as $duplicate) {
                $candidate = (string) ($duplicate->invoice_status ?? 'Not invoiced');
                if (($invoiceStatusRank[strtolower($candidate)] ?? 1) > ($invoiceStatusRank[strtolower($bestInvoiceStatus)] ?? 1)) {
                    $bestInvoiceStatus = $candidate;
                }
            }
            $merged['invoice_status'] = $bestInvoiceStatus;

            // Preserve all distinct notes on the surviving row; full original rows are archived below.
            $notes = [];
            foreach ($records as $record) {
                $note = trim((string) ($record->notes ?? ''));
                if ($note !== '' && !in_array($note, $notes, true)) $notes[] = $note;
            }
            if ($notes) $merged['notes'] = implode("\n\n[Additional duplicate record note]\n", $notes);

            $archiveRows = [];
            foreach ($duplicates as $duplicate) {
                $archiveRows[] = [
                    'original_load_id' => $duplicate->id,
                    'load_number' => $duplicate->load_number,
                    'record_data' => json_encode((array) $duplicate, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                    'archive_reason' => 'Duplicate load number consolidated into dispatch load '.$keeper->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('dispatch_load_duplicate_archives')->insert($archiveRows);

            unset($merged['id'], $merged['created_at'], $merged['deleted_at']);
            $merged['load_number_key'] = $key;
            $merged['updated_at'] = $now;
            DB::table('dispatch_loads')->where('id', $keeper->id)->update($merged);
            DB::table('dispatch_loads')->whereIn('id', array_map(fn ($record) => $record->id, $duplicates))->delete();
        }

        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->unique('load_number_key', 'dispatch_loads_load_number_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('dispatch_loads', function (Blueprint $table) {
            $table->dropUnique('dispatch_loads_load_number_key_unique');
            $table->dropColumn('load_number_key');
        });

        // The archive table is intentionally retained so duplicate snapshots are not destroyed by rollback.
    }
};
