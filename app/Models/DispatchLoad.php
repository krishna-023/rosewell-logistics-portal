<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispatchLoad extends Model
{
    use SoftDeletes;

    public const INVOICE_STATUSES = ['Not invoiced', 'Draft', 'Sent', 'Paid', 'Overdue', 'Disputed', 'Void'];

    /** Normalize a load number for case-insensitive, whitespace-insensitive matching. */
    public static function normalizeLoadNumberKey(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));
        $text = preg_replace('/\s+/u', '', $text) ?? $text;
        $text = mb_strtoupper($text, 'UTF-8');

        return $text === '' ? null : $text;
    }

    /** Keep the stored display value and its unique lookup key in sync. */
    public function setLoadNumberAttribute(mixed $value): void
    {
        $displayValue = trim((string) ($value ?? ''));
        $this->attributes['load_number'] = $displayValue === '' ? null : $displayValue;
        $this->attributes['load_number_key'] = self::normalizeLoadNumberKey($displayValue);
    }

    protected $fillable = [
        'work_day', 'sequence', 'driver', 'company', 'load_number', 'invoice_number', 'status',
        'pickup', 'delivery', 'amount', 'remarks_amount', 'notes', 'applied_for_payment', 'invoice_status', 'quote_request_id',
    ];

    protected function casts(): array
    {
        return [
            'work_day' => 'date',
            'amount' => 'decimal:2',
            'remarks_amount' => 'decimal:2',
            'applied_for_payment' => 'boolean',
        ];
    }

    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }
}
