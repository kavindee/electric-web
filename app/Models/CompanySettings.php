<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySettings extends Model
{
    protected $fillable = [
        'business_name', 'address', 'phone', 'email',
        'logo_path', 'receipt_logo_path', 'tax_registration_no', 'currency_symbol', 'updated_by',
    ];

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}