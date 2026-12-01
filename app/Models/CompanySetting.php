<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'default_tax_rate' => 'decimal:2',
    ];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'company_name' => 'PT Dinaco Grasia',
            'tagline' => 'Manufaktur Personal Care, Home Care & OEM Toll Manufacturing',
            'address' => 'Jl. Kawasan Industri Terboyo Blok M-18, Genuk',
            'city' => 'Semarang 50112, Jawa Tengah',
            'phone' => '(024) 6582-9901',
            'email' => 'info@dinacograsia.co.id',
            'website' => 'www.dinacograsia.co.id',
            'npwp' => '01.842.910.4-517.000',
            'default_tax_rate' => 11.00,
            'bank_info' => 'BCA KCU Pemuda Semarang • No. Rek 009-388-1920 a.n. PT Dinaco Grasia',
        ]);
    }
}
