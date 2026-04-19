<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PayCardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('pay_cards')->insert([
            [
                'round_number' => '596434',
                'round_name' => 'Primary',
                'postable' => 0.72,
                'small_packet' => 0.83,
                'packet' => 0.90,
                'standard' => 1.20,
                'heavy' => null,
                'collections' => 0.74,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'round_number' => '598208',
                'round_name' => 'Secondary',
                'postable' => 0.56,
                'small_packet' => 0.64,
                'packet' => 0.70,
                'standard' => 0.93,
                'heavy' => null,
                'collections' => 0.74,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'round_number' => '593038',
                'round_name' => 'Occasional',
                'postable' => 0.56,
                'small_packet' => 0.65,
                'packet' => 0.71,
                'standard' => 0.94,
                'heavy' => 1.00,
                'collections' => 0.74,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}