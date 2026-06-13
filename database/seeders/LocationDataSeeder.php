<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Province;
use App\Models\District;
use App\Models\Ward;

class LocationDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Đang tải dữ liệu Tỉnh/Quận/Phường của Hà Nội từ open-api.vn...');

        try {
            $response = Http::withoutVerifying()
                ->timeout(30)
                ->get('https://provinces.open-api.vn/api/p/1?depth=3');

            if (!$response->successful()) {
                $this->command->error('Lỗi khi tải dữ liệu từ API.');
                return;
            }

            $data = $response->json();

            // 1. Tạo Province
            $province = Province::updateOrCreate(
                ['code' => $data['code']],
                [
                    'name' => $data['name'],
                    'slug' => Str::slug($data['name']),
                    'type' => 'city'
                ]
            );

            $districtCount = 0;
            $wardCount = 0;

            // 2. Tạo Districts
            foreach ($data['districts'] as $distData) {
                $district = District::updateOrCreate(
                    ['code' => $distData['code']],
                    [
                        'province_id' => $province->id,
                        'name' => $distData['name'],
                        'slug' => Str::slug($distData['name']),
                        'type' => 'district'
                    ]
                );
                $districtCount++;

                // 3. Tạo Wards
                foreach ($distData['wards'] as $wardData) {
                    Ward::updateOrCreate(
                        ['code' => $wardData['code']],
                        [
                            'district_id' => $district->id,
                            'name' => $wardData['name'],
                            'slug' => Str::slug($wardData['name']),
                            'type' => 'ward'
                        ]
                    );
                    $wardCount++;
                }
            }

            $this->command->info("Thành công! Đã tạo 1 Tỉnh, {$districtCount} Quận/Huyện, {$wardCount} Phường/Xã.");

        } catch (\Exception $e) {
            $this->command->error("Lỗi Exception: " . $e->getMessage());
        }
    }
}
