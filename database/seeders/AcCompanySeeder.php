<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcCompanySeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            'Samsung', 'LG', 'Daikin', 'Voltas',
            'Blue Star', 'Hitachi', 'Carrier', 'Panasonic',
        ];

        foreach ($companies as $name) {
            DB::table('ac_companies')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
