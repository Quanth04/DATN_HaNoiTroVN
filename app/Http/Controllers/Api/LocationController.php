<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Province;
use App\Models\District;
use App\Models\Ward;
class LocationController extends Controller
{
    public function provinces()
    {
        return Province::all();
    }

    public function districts($province)
    {
        return District::where('province_id', $province)
            ->orderByRaw("
                CASE
                    WHEN name LIKE 'Quận %' THEN 1
                    WHEN name LIKE 'Huyện %' THEN 2
                    WHEN name LIKE 'Thị xã %' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('name')
            ->get();
    }

    public function wards($district)
    {
        return Ward::where('district_id', $district)
            ->orderBy('name')
            ->get();
    }
}
