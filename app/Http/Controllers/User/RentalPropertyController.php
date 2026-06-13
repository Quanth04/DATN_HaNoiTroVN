<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PropertyImage;
use App\Models\RentalProperty;
use App\Models\RentalUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RentalPropertyController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->q);

        $properties = RentalProperty::with('coverImage')
            ->withCount([
                'rentalUnits',
                'rentalUnits as vacant_units_count' => fn ($q) => $q->where('status', 'vacant'),
                'rentalUnits as occupied_units_count' => fn ($q) => $q->whereIn('status', ['occupied', 'soon_expiring', 'debt']),
            ])
            ->where('user_id', auth()->id())
            ->when($keyword, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('address', 'like', "%{$keyword}%")))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('user.rental.properties.index', compact('properties', 'keyword'));
    }

    public function create()
    {
        return view('user.rental.properties.create', ['property' => new RentalProperty()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $property = RentalProperty::create($this->payload($data) + ['user_id' => auth()->id()]);
            $this->storeImages($request, $property);

            if ($request->boolean('auto_create_units')) {
                $this->ensureSampleUnits($property, (int) ($data['room_count'] ?? 0));
            }
        });

        return redirect()->route('user.rental-properties.index')->with('success', 'Đã tạo nhà trọ.');
    }

    public function edit(RentalProperty $rentalProperty)
    {
        $this->authorizeOwner($rentalProperty);
        $rentalProperty->load('images');

        return view('user.rental.properties.edit', ['property' => $rentalProperty]);
    }

    public function update(Request $request, RentalProperty $rentalProperty)
    {
        $this->authorizeOwner($rentalProperty);
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $rentalProperty, $data) {
            $rentalProperty->update($this->payload($data));
            $this->storeImages($request, $rentalProperty);

            if ($request->boolean('auto_create_units')) {
                $this->ensureSampleUnits($rentalProperty, (int) ($data['room_count'] ?? 0));
            }
        });

        return redirect()->route('user.rental-properties.index')->with('success', 'Đã cập nhật nhà trọ.');
    }

    public function destroy(RentalProperty $rentalProperty)
    {
        $this->authorizeOwner($rentalProperty);

        if ($rentalProperty->rentalUnits()->exists() || $rentalProperty->activeContracts()->exists()) {
            $rentalProperty->update(['status' => 'inactive']);

            return back()->with('success', 'Đã chuyển sang ngưng hoạt động vì đang có dữ liệu liên kết.');
        }

        $rentalProperty->delete();

        return back()->with('success', 'Đã xóa nhà trọ.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:motel,apartment,whole_house,other'],
            'room_count' => ['nullable', 'integer', 'min:0'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:500'],
            'province' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'street_address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'house_rules' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:500'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', 'in:active,inactive'],
            'auto_create_units' => ['nullable', 'boolean'],
        ]);
    }

    private function payload(array $data): array
    {
        unset($data['images']);
        unset($data['auto_create_units']);

        $data['province'] = $data['province'] ?: 'Hà Nội';
        $data['address'] = $data['address'] ?: $this->buildAddress($data);

        return $data;
    }

    private function buildAddress(array $data): string
    {
        return collect([
            $data['street_address'] ?? null,
            $data['ward'] ?? null,
            $data['district'] ?? null,
            $data['province'] ?? 'Hà Nội',
        ])->filter()->implode(', ');
    }

    private function storeImages(Request $request, RentalProperty $property): void
    {
        if (!$request->hasFile('images')) {
            return;
        }

        $hasCover = $property->images()->where('is_cover', true)->exists();
        $sortOrder = (int) $property->images()->max('sort_order');

        foreach ($request->file('images', []) as $image) {
            $path = $image->store('properties', 'public');
            $isCover = !$hasCover;

            PropertyImage::create([
                'property_id' => $property->id,
                'image_path' => $path,
                'is_cover' => $isCover,
                'sort_order' => ++$sortOrder,
            ]);

            if ($isCover) {
                $property->update(['image' => $path]);
                $hasCover = true;
            }
        }
    }

    private function createSampleUnits(RentalProperty $property, int $roomCount, int $startNumber = 1): void
    {
        $roomCount = min($roomCount, 200);

        if ($property->type === 'whole_house') {
            if ($property->rentalUnits()->exists()) {
                return;
            }

            RentalUnit::create([
                'user_id' => $property->user_id,
                'property_id' => $property->id,
                'room_code' => 'NHA',
                'name' => 'Toàn bộ nhà',
                'type' => 'whole_house',
                'base_price' => 0,
                'status' => 'vacant',
            ]);

            return;
        }

        $unitType = $property->type === 'apartment' ? 'apartment' : 'room';
        $endNumber = $startNumber + $roomCount - 1;

        for ($i = $startNumber; $i <= $endNumber; $i++) {
            $code = 'P' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);

            RentalUnit::create([
                'user_id' => $property->user_id,
                'property_id' => $property->id,
                'room_code' => $code,
                'name' => $code,
                'type' => $unitType,
                'base_price' => 0,
                'status' => 'vacant',
            ]);
        }
    }

    private function ensureSampleUnits(RentalProperty $property, int $roomCount): void
    {
        $roomCount = min($roomCount, 200);

        if ($roomCount <= 0) {
            return;
        }

        $existingCount = $property->rentalUnits()->count();
        if ($existingCount >= $roomCount) {
            return;
        }

        $this->createSampleUnits($property, $roomCount - $existingCount, $existingCount + 1);
    }

    private function authorizeOwner(RentalProperty $property): void
    {
        abort_unless($property->user_id === auth()->id() || auth()->user()?->hasRole('admin'), 403);
    }
}
