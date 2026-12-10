<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySettings extends Model
{
    protected $fillable = [
        'business_name', 'address', 'phone', 'email',
        'logo_path', 'receipt_logo_path', 'tax_registration_no', 'currency_symbol', 'updated_by',
        'barcode_enabled',
    ];

    protected $casts = [
        'barcode_enabled' => 'boolean',
    ];

    /** Whether this shop uses barcodes. On unless switched off in Company Settings. */
    public static function barcodesEnabled(): bool
    {
        return once(fn () => (bool) (static::first()?->barcode_enabled ?? true));
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}