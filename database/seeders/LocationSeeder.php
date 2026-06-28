<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            'Maharashtra' => ['Mumbai', 'Pune', 'Nagpur', 'Nashik'],
            'Karnataka'   => ['Bengaluru', 'Mysuru', 'Hubli', 'Mangaluru'],
            'Tamil Nadu'  => ['Chennai', 'Coimbatore', 'Madurai', 'Salem'],
            'Delhi'       => ['New Delhi', 'Dwarka', 'Rohini'],
            'Gujarat'     => ['Ahmedabad', 'Surat', 'Vadodara'],
        ];

        foreach ($locations as $stateName => $districts) {
            $stateId = DB::table('states')->insertGetId([
                'name'       => $stateName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($districts as $districtName) {
                DB::table('districts')->insert([
                    'state_id'   => $stateId,
                    'name'       => $districtName,
                    'boundary'   => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
