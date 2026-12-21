<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['code' => 'SV', 'name_es' => 'El Salvador', 'name_en' => 'El Salvador', 'flag_emoji' => '🇸🇻', 'supports_official_payroll_rules' => false],
            ['code' => 'GT', 'name_es' => 'Guatemala', 'name_en' => 'Guatemala', 'flag_emoji' => '🇬🇹', 'supports_official_payroll_rules' => false],
            ['code' => 'HN', 'name_es' => 'Honduras', 'name_en' => 'Honduras', 'flag_emoji' => '🇭🇳', 'supports_official_payroll_rules' => false],
            ['code' => 'NI', 'name_es' => 'Nicaragua', 'name_en' => 'Nicaragua', 'flag_emoji' => '🇳🇮', 'supports_official_payroll_rules' => false],
            ['code' => 'CR', 'name_es' => 'Costa Rica', 'name_en' => 'Costa Rica', 'flag_emoji' => '🇨🇷', 'supports_official_payroll_rules' => false],
            ['code' => 'PA', 'name_es' => 'Panamá', 'name_en' => 'Panama', 'flag_emoji' => '🇵🇦', 'supports_official_payroll_rules' => false],
            ['code' => 'MX', 'name_es' => 'México', 'name_en' => 'Mexico', 'flag_emoji' => '🇲🇽', 'supports_official_payroll_rules' => false],
            ['code' => 'US', 'name_es' => 'Estados Unidos', 'name_en' => 'United States', 'flag_emoji' => '🇺🇸', 'supports_official_payroll_rules' => false],
            ['code' => 'ES', 'name_es' => 'España', 'name_en' => 'Spain', 'flag_emoji' => '🇪🇸', 'supports_official_payroll_rules' => false],
            ['code' => 'CO', 'name_es' => 'Colombia', 'name_en' => 'Colombia', 'flag_emoji' => '🇨🇴', 'supports_official_payroll_rules' => false],
            ['code' => 'AR', 'name_es' => 'Argentina', 'name_en' => 'Argentina', 'flag_emoji' => '🇦🇷', 'supports_official_payroll_rules' => false],
            ['code' => 'CL', 'name_es' => 'Chile', 'name_en' => 'Chile', 'flag_emoji' => '🇨🇱', 'supports_official_payroll_rules' => false],
            ['code' => 'PE', 'name_es' => 'Perú', 'name_en' => 'Peru', 'flag_emoji' => '🇵🇪', 'supports_official_payroll_rules' => false],
            ['code' => 'DO', 'name_es' => 'República Dominicana', 'name_en' => 'Dominican Republic', 'flag_emoji' => '🇩🇴', 'supports_official_payroll_rules' => false],
        ];

        foreach ($countries as $country) {
            Country::updateOrCreate(['code' => $country['code']], $country);
        }
    }
}
