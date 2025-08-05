<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Countries;
use League\ISO3166\ISO3166;
use libphonenumber\PhoneNumberUtil;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        // $iso3166 = new ISO3166();
        // $phoneUtil = PhoneNumberUtil::getInstance();

        // $countries = [];

        // foreach ($iso3166->all() as $item) {
        //     // $item = ['name' => 'Afghanistan', 'alpha2' => 'AF', ...]
        //     try {
        //         $countryCode = $phoneUtil->getCountryCodeForRegion($item['alpha2']);
        //         $phoneCode = $countryCode ? '+' . $countryCode : null;
        //     } catch (\Throwable $e) {
        //         // kalau region code tidak dikenali, biarkan null
        //         $phoneCode = null;
        //     }

        //     $countries[] = [
        //         'country'     => $item['name'],
        //         'short'       => $item['alpha2'],
        //         'phone_code'  => $phoneCode,
        //         'icon'        => null,
        //         'soft_delete' => 0,
        //     ];
        // }

        // // Bulk insert (hati‐hati jika tabel sudah ada data, bisa gunakan upsert())
        // Countries::insert($countries);
    }
}
