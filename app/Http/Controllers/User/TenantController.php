<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\RentalProperty;
use App\Models\RentalUnit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->q);
        $propertyId = $request->integer('property_id') ?: null;
        $unitId = $request->integer('rental_unit_id') ?: null;
        $residence = $request->input('temporary_residence');
        $baseQuery = Tenant::where('owner_id', auth()->id());

        $tenantCounts = [
            'all' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->whereHas('activeContracts')->count(),
            'representative' => (clone $baseQuery)->whereHas('activeContracts', fn ($q) => $q->where('contract_tenants.role', 'representative'))->count(),
            'registered' => (clone $baseQuery)->where('temporary_residence_registered', true)->count(),
            'unregistered' => (clone $baseQuery)->where('temporary_residence_registered', false)->count(),
        ];

        $tenants = Tenant::with(['activeContracts.rentalUnit.property'])
            ->where('owner_id', auth()->id())
            ->when($keyword, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('full_name', 'like', "%{$keyword}%")
                ->orWhere('phone', 'like', "%{$keyword}%")
                ->orWhere('identity_number', 'like', "%{$keyword}%")))
            ->when($propertyId, fn ($q) => $q->whereHas('activeContracts', fn ($c) => $c->where('property_id', $propertyId)))
            ->when($unitId, fn ($q) => $q->whereHas('activeContracts', fn ($c) => $c->where('rental_unit_id', $unitId)))
            ->when($residence === 'registered', fn ($q) => $q->where('temporary_residence_registered', true))
            ->when($residence === 'unregistered', fn ($q) => $q->where('temporary_residence_registered', false))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $properties = RentalProperty::where('user_id', auth()->id())->orderBy('name')->get();
        $units = RentalUnit::with('property')
            ->whereHas('property', fn ($q) => $q->where('user_id', auth()->id()))
            ->orderBy('name')
            ->get();

        return view('user.rental.tenants.index', compact(
            'tenants',
            'keyword',
            'properties',
            'units',
            'propertyId',
            'unitId',
            'residence',
            'tenantCounts'
        ));
    }

    public function create()
    {
        return view('user.rental.tenants.create', ['tenant' => new Tenant()]);
    }

    public function store(Request $request)
    {
        Tenant::create($this->payload($request) + ['owner_id' => auth()->id()]);

        return redirect()->route('user.tenants.index')->with('success', 'Đã tạo khách thuê.');
    }

    public function edit(Tenant $tenant)
    {
        $this->authorizeTenant($tenant);

        return view('user.rental.tenants.edit', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $this->authorizeTenant($tenant);
        $tenant->update($this->payload($request, $tenant));

        return redirect()->route('user.tenants.index')->with('success', 'Đã cập nhật khách thuê.');
    }

    public function destroy(Tenant $tenant)
    {
        $this->authorizeTenant($tenant);

        if ($tenant->contracts()->where('contracts.status', 'active')->exists()) {
            return back()->with('error', 'Không thể xóa khách thuê đang nằm trong hợp đồng hiệu lực.');
        }

        $tenant->delete();

        return back()->with('success', 'Đã xóa khách thuê.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'hometown' => ['nullable', 'string', 'max:500'],
            'identity_number' => ['nullable', 'string', 'max:30'],
            'identity_issued_date' => ['nullable', 'date'],
            'identity_issued_place' => ['nullable', 'string', 'max:255'],
            'identity_front_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'identity_back_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:500'],
            'permanent_address' => ['nullable', 'string', 'max:500'],
            'temporary_address' => ['nullable', 'string', 'max:500'],
            'temporary_residence_registered' => ['nullable', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string'],
        ]);
    }

    private function payload(Request $request, ?Tenant $tenant = null): array
    {
        $data = $this->validated($request);
        $data['temporary_residence_registered'] = $request->boolean('temporary_residence_registered');
        $data['user_id'] = $this->matchedUserId($data['phone'] ?? null, $data['email'] ?? null);

        foreach (['identity_front_image', 'identity_back_image'] as $field) {
            if (!$request->hasFile($field)) {
                unset($data[$field]);
                continue;
            }

            if ($tenant?->{$field}) {
                Storage::disk('public')->delete($tenant->{$field});
            }

            $data[$field] = $request->file($field)->store('tenants/identity', 'public');
        }

        return $data;
    }

    private function matchedUserId(?string $phone, ?string $email): ?int
    {
        $email = $email ? mb_strtolower(trim($email)) : null;
        $phoneDigits = $phone ? preg_replace('/\D+/', '', $phone) : null;

        if (!$email && !$phoneDigits) {
            return null;
        }

        return User::query()
            ->where(function ($query) use ($email, $phone, $phoneDigits) {
                if ($email) {
                    $query->orWhereRaw('LOWER(email) = ?', [$email]);
                }

                if ($phoneDigits) {
                    $query->orWhere('phone', $phone)
                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '.', ''), '-', ''), '+', '') = ?", [$phoneDigits]);
                }
            })
            ->value('id');
    }

    private function authorizeTenant(Tenant $tenant): void
    {
        abort_unless($tenant->owner_id === auth()->id() || auth()->user()?->hasRole('admin'), 403);
    }
}
