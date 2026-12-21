<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name_es',
        'name_en',
        'flag_emoji',
        'supports_official_payroll_rules',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'supports_official_payroll_rules' => 'boolean',
            'enabled' => 'boolean',
        ];
    }
}
