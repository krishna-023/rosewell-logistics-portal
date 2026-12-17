<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class QuoteRequest extends Model
{
    protected $fillable = [
        'contact_name', 'company_name', 'email', 'phone', 'service',
        'pickup_city', 'delivery_city', 'pickup_date', 'freight_details', 'status',
    ];

    protected function casts(): array
    {
        return ['pickup_date' => 'date'];
    }

    public function dispatchLoad(): HasOne
    {
        return $this->hasOne(DispatchLoad::class);
    }
}
