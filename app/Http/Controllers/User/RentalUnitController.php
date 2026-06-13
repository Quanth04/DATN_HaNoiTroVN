<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\RentalProperty;
use App\Models\RentalUnit;
use App\Services\RentalStatusService;
use Illuminate\Http\Request;

class RentalUnitController extends Controller
{
    public function index(Request $request, RentalStatusService $rentalStatusService)
    {
        $rentalStatusService->syncOwner(auth()->id());

        $keyword = trim((string) $request->q);
        $propertyId = $request->filled('property_id') ? (int) $request->property_id : null;
        $status = $request->status;
        $properties = RentalProperty::where('user_id', auth()->id())->orderBy('name')->get();
        $baseQuery = $this->ownedUnitsQuery();

        $statusCounts = [
            'all' => (clone $baseQuery)->count(),
            'occupied' => (clone $baseQuery)->where('status', 'occupied')->count(),
            'vacant' => (clone $baseQuery)->where('status', 'vacant')->count(),
            'reserved' => (clone $baseQuery)->where('status', 'reserved')->count(),
            'soon_expiring' => (clone $baseQuery)->where('status', 'soon_expiring')->count(),
            'debt' => (clone $baseQuery)->where('status', 'debt')->count(),
            'maintenance' => (clone $baseQuery)->where('status', 'maintenance')->count(),
            'inactive' => (clone $baseQuery)->where('status', 'inactive')->count(),
        ];

        $units = RentalUnit::with(['property', 'activeContract.tenants'])
            ->where(fn ($q) => $this->ownedUnitsConstraint($q))
            ->when($keyword, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('room_code', 'like', "%{$keyword}%")))
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('user.rental.units.index', compact('units', 'properties', 'keyword', 'propertyId', 'status', 'statusCounts'));
    }

    public function create(Request $request)
    {
        $properties = RentalProperty::where('user_id', auth()->id())->orderBy('name')->get();
        $selectedPropertyId = $request->filled('property_id') && $properties->contains('id', (int) $request->property_id)
            ? (int) $request->property_id
            : null;

        return view('user.rental.units.create', [
            'unit' => new RentalUnit(['property_id' => $selectedPropertyId]),
            'properties' => $properties,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->authorizeProperty($data['property_id'] ? (int) $data['property_id'] : null);

        RentalUnit::create($this->normalizeStatus($data) + ['user_id' => auth()->id()]);

        return redirect()
            ->route('user.rental-units.index', array_filter(['property_id' => $data['property_id'] ?? null]))
            ->with('success', 'Đã tạo phòng/đơn vị thuê.');
    }

    public function edit(RentalUnit $rentalUnit)
    {
        $this->authorizeUnit($rentalUnit);

        return view('user.rental.units.edit', [
            'unit' => $rentalUnit,
            'properties' => RentalProperty::where('user_id', auth()->id())->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, RentalUnit $rentalUnit)
    {
        $this->authorizeUnit($rentalUnit);
        $data = $this->validated($request);
        $this->authorizeProperty($data['property_id'] ? (int) $data['property_id'] : null);

        $rentalUnit->update($this->normalizeStatus($data, $rentalUnit));

        return redirect()
            ->route('user.rental-units.index', array_filter(['property_id' => $data['property_id'] ?? null]))
            ->with('success', 'Đã cập nhật phòng/đơn vị thuê.');
    }

    public function destroy(RentalUnit $rentalUnit)
    {
        $this->authorizeUnit($rentalUnit);

        if ($rentalUnit->contracts()->where('status', 'active')->exists()) {
            return back()->with('error', 'Không thể xóa phòng đang có hợp đồng hiệu lực.');
        }

        if ($rentalUnit->contracts()->exists() || $rentalUnit->invoices()->exists()) {
            $rentalUnit->update(['status' => 'inactive']);

            return back()->with('success', 'Đã chuyển phòng sang ngưng hoạt động.');
        }

        $rentalUnit->delete();

        return back()->with('success', 'Đã xóa phòng/đơn vị thuê.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'property_id' => ['nullable', 'exists:properties,id'],
            'room_code' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:room,apartment,whole_house'],
            'floor' => ['nullable', 'string', 'max:50'],
            'area' => ['nullable', 'numeric', 'min:0'],
            'max_occupants' => ['nullable', 'integer', 'min:0'],
            'base_price' => ['required', 'integer', 'min:0'],
            'deposit_amount' => ['nullable', 'integer', 'min:0'],
            'electricity_price' => ['nullable', 'integer', 'min:0'],
            'current_electricity_index' => ['nullable', 'numeric', 'min:0'],
            'water_price' => ['nullable', 'integer', 'min:0'],
            'current_water_index' => ['nullable', 'numeric', 'min:0'],
            'service_price' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:vacant,occupied,reserved,maintenance,inactive,soon_expiring,debt'],
            'note' => ['nullable', 'string'],
        ]);
    }

    private function normalizeStatus(array $data, ?RentalUnit $unit = null): array
    {
        if (empty($data['property_id'])) {
            $data['property_id'] = null;
        }

        if ($unit?->contracts()->where('status', 'active')->exists()) {
            $data['status'] = 'occupied';
        } elseif (in_array($data['status'], ['occupied', 'soon_expiring', 'debt'], true)) {
            $data['status'] = 'vacant';
        }

        return $data;
    }

    private function authorizeProperty(?int $propertyId): void
    {
        if (!$propertyId) {
            return;
        }

        abort_unless(
            RentalProperty::where('id', $propertyId)->where('user_id', auth()->id())->exists()
                || auth()->user()?->hasRole('admin'),
            403
        );
    }

    private function authorizeUnit(RentalUnit $unit): void
    {
        abort_unless(
            $unit->user_id === auth()->id()
                || $unit->property()->where('user_id', auth()->id())->exists()
                || auth()->user()?->hasRole('admin'),
            403
        );
    }

    private function ownedUnitsQuery()
    {
        return RentalUnit::query()->where(fn ($q) => $this->ownedUnitsConstraint($q));
    }

    private function ownedUnitsConstraint($query): void
    {
        $query->where('user_id', auth()->id())
            ->orWhereHas('property', fn ($q) => $q->where('user_id', auth()->id()));
    }
}
