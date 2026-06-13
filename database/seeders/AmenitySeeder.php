<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            'Gác lửng',
            'Wifi',
            'Vệ sinh trong',
            'Phòng tắm',
            'Bình nóng lạnh',
            'Kệ bếp',
            'Máy giặt',
            'Tivi',
            'Điều hòa',
            'Tủ lạnh',
            'Giường nệm',
            'Tủ áo quần',
            'Ban công/sân thượng',
            'Thang máy',
            'Bãi để xe riêng',
            'Camera an ninh',
            'Hồ bơi',
            'Sân vườn',
        ];

        foreach ($amenities as $name) {
            Amenity::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }
    }
}
