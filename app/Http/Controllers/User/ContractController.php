<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\ContractFile;
use App\Models\ContractRenewal;
use App\Models\ContractStatusLog;
use App\Models\RentalProperty;
use App\Models\RentalUnit;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RentalStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContractController extends Controller
{
    private const MANAGED_STATUSES = ['draft', 'pending_confirmation', 'active', 'soon_expiring', 'expired', 'ended', 'liquidated', 'cancelled', 'rejected'];
    private const ACTIVE_LIKE_STATUSES = ['pending_confirmation', 'active'];

    public function index(Request $request, RentalStatusService $rentalStatusService)
    {
        $rentalStatusService->syncOwner(auth()->id());

        return $this->contractList($request, 'managed');
    }

    public function mine(Request $request)
    {
        return $this->contractList($request, 'mine');
    }

    public function show(Contract $contract)
    {
        $this->authorizeContractView($contract);

        $contract->load([
            'owner',
            'property',
            'rentalUnit',
            'tenants.user',
            'confirmedBy',
            'files.uploader',
            'statusLogs.actor',
            'renewals' => fn ($q) => $q->latest(),
            'latestRenewal',
            'invoices' => fn ($q) => $q->latest(),
        ]);

        $mode = $contract->owner_id === auth()->id() ? 'managed' : 'mine';

        return view('user.rental.contracts.show', compact('contract', 'mode'));
    }

    public function create(Request $request)
    {
        $contract = new Contract([
            'start_date' => now()->toDateString(),
            'payment_cycle' => 'monthly',
            'payment_due_day' => 1,
            'utilities_included' => true,
            'status' => 'pending_confirmation',
            'terms' => $this->defaultTerms(),
        ]);

        if ($request->filled('rental_unit_id')) {
            $unit = $this->ownerUnitQuery()
                ->whereKey($request->integer('rental_unit_id'))
                ->where('status', 'vacant')
                ->whereDoesntHave('contracts', fn ($q) => $q->whereIn('status', self::ACTIVE_LIKE_STATUSES))
                ->first();

            if ($unit) {
                $this->fillContractFromUnit($contract, $unit);
            }
        }

        return view('user.rental.contracts.create', $this->formData($contract));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $tenantIds = $this->tenantIds($request);
        abort_if(count($tenantIds) === 0, 422, 'Hợp đồng phải có ít nhất một khách thuê.');
        $representativeId = $this->representativeId($data, $tenantIds);
        $targetStatus = $request->input('action') === 'draft' ? 'draft' : 'pending_confirmation';

        DB::transaction(function () use ($request, $data, $tenantIds, $representativeId, $targetStatus) {
            $unit = $this->ownerUnitQuery()
                ->whereKey($data['rental_unit_id'])
                ->where('status', 'vacant')
                ->whereDoesntHave('contracts', fn ($q) => $q->whereIn('status', self::ACTIVE_LIKE_STATUSES))
                ->lockForUpdate()
                ->firstOrFail();

            $this->updateUnitSnapshot($unit, $data);
            $data = $this->prepareContractData($request, $data);
            $data['status'] = $targetStatus;

            $contract = Contract::create([
                'owner_id' => auth()->id(),
                'property_id' => $unit->property_id,
                'rental_unit_id' => $unit->id,
                'contract_code' => $this->generateContractCode(),
            ] + $data);

            $this->syncTenants($contract, $tenantIds, $representativeId);
            $this->storeContractFiles($request, $contract);
            $this->logStatus($contract, null, $targetStatus, $targetStatus === 'draft' ? 'Lưu nháp hợp đồng' : 'Tạo và gửi hợp đồng cho người thuê xác nhận');

            if ($targetStatus === 'pending_confirmation') {
                $unit->update(['status' => 'reserved']);
            }
        });

        return redirect()->route('user.contracts.index')->with('success', 'Đã tạo hợp đồng.');
    }

    public function edit(Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->status === 'draft', 403, 'Chỉ được sửa hợp đồng nháp.');

        $contract->load(['tenants', 'files']);

        return view('user.rental.contracts.edit', $this->formData($contract));
    }

    public function update(Request $request, Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->status === 'draft', 403, 'Chỉ được sửa hợp đồng nháp.');

        $data = $this->validated($request, $contract);
        $tenantIds = $this->tenantIds($request);
        abort_if(count($tenantIds) === 0, 422, 'Hợp đồng phải có ít nhất một khách thuê.');
        $representativeId = $this->representativeId($data, $tenantIds);
        $targetStatus = $request->input('action') === 'draft' ? 'draft' : 'pending_confirmation';

        DB::transaction(function () use ($request, $contract, $data, $tenantIds, $representativeId, $targetStatus) {
            $oldUnitId = $contract->rental_unit_id;
            $unit = $this->ownerUnitQuery()
                ->whereKey($data['rental_unit_id'])
                ->where(function ($q) use ($contract) {
                    $q->where('status', 'vacant')->orWhere('id', $contract->rental_unit_id);
                })
                ->whereDoesntHave('contracts', fn ($q) => $q
                    ->whereIn('status', self::ACTIVE_LIKE_STATUSES)
                    ->whereKeyNot($contract->id))
                ->lockForUpdate()
                ->firstOrFail();

            $this->updateUnitSnapshot($unit, $data);
            $data = $this->prepareContractData($request, $data, $contract);
            $data['status'] = $targetStatus;
            $data['property_id'] = $unit->property_id;
            $contract->update($data);

            $this->syncTenants($contract, $tenantIds, $representativeId);
            $this->storeContractFiles($request, $contract);

            if ($oldUnitId !== $unit->id) {
                $this->refreshUnitStatus($oldUnitId);
            }

            if ($targetStatus === 'pending_confirmation') {
                $unit->update(['status' => 'reserved']);
            } else {
                $this->refreshUnitStatus($unit->id);
            }

            $this->logStatus($contract, 'draft', $targetStatus, $targetStatus === 'draft' ? 'Cập nhật hợp đồng nháp' : 'Gửi hợp đồng cho người thuê xác nhận');
        });

        return redirect()->route('user.contracts.index')->with('success', 'Đã cập nhật hợp đồng.');
    }

    public function sendForConfirmation(Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless(in_array($contract->status, ['draft', 'pending_confirmation'], true), 403);

        if ($contract->status === 'pending_confirmation') {
            return back()->with('success', 'Đã gửi lại thông báo xác nhận cho người thuê.');
        }

        DB::transaction(function () use ($contract) {
            $oldStatus = $contract->status;
            $contract->update(['status' => 'pending_confirmation']);
            $contract->rentalUnit?->update(['status' => 'reserved']);
            $this->logStatus($contract, $oldStatus, 'pending_confirmation', 'Gửi hợp đồng cho người thuê xác nhận');
        });

        return back()->with('success', 'Đã gửi hợp đồng cho người thuê xác nhận.');
    }

    public function accept(Contract $contract)
    {
        $this->authorizeTenantAction($contract);
        abort_unless($contract->status === 'pending_confirmation', 403);

        DB::transaction(function () use ($contract) {
            $oldStatus = $contract->status;
            $tenantIds = $contract->tenants()
                ->where(fn ($q) => $this->whereCurrentUserTenant($q))
                ->pluck('tenants.id')
                ->all();

            foreach ($tenantIds as $tenantId) {
                $contract->tenants()->updateExistingPivot($tenantId, [
                    'confirmation_status' => 'accepted',
                    'confirmed_at' => now(),
                    'rejected_at' => null,
                ]);
            }

            $officialPdf = $contract->files()->where('type', 'pdf')->latest()->value('path');
            $contract->update([
                'status' => 'active',
                'signed_at' => now(),
                'confirmed_at' => now(),
                'confirmed_by' => auth()->id(),
                'locked_at' => now(),
                'official_pdf_path' => $officialPdf,
            ]);
            $contract->rentalUnit?->update(['status' => 'occupied']);
            $this->logStatus($contract, $oldStatus, 'active', 'Người thuê xác nhận đồng ý hợp đồng');
        });

        return back()->with('success', 'Bạn đã đồng ý hợp đồng. Hợp đồng đã chuyển sang hiệu lực.');
    }

    public function reject(Request $request, Contract $contract)
    {
        $this->authorizeTenantAction($contract);
        abort_unless($contract->status === 'pending_confirmation', 403);

        $data = $request->validate(['reject_reason' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($contract, $data) {
            $oldStatus = $contract->status;
            $tenantIds = $contract->tenants()
                ->where(fn ($q) => $this->whereCurrentUserTenant($q))
                ->pluck('tenants.id')
                ->all();

            foreach ($tenantIds as $tenantId) {
                $contract->tenants()->updateExistingPivot($tenantId, [
                    'confirmation_status' => 'rejected',
                    'rejected_at' => now(),
                ]);
            }

            $contract->update([
                'status' => 'rejected',
                'reject_reason' => $data['reject_reason'] ?? null,
            ]);
            $this->refreshUnitStatus($contract->rental_unit_id);
            $this->logStatus($contract, $oldStatus, 'rejected', $data['reject_reason'] ?? 'Người thuê từ chối hợp đồng');
        });

        return back()->with('success', 'Bạn đã từ chối hợp đồng.');
    }

    public function cancel(Request $request, Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless(in_array($contract->status, ['draft', 'pending_confirmation'], true), 403);

        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:1000']]);

        DB::transaction(function () use ($contract, $data) {
            $oldStatus = $contract->status;
            $contract->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $data['cancel_reason'] ?? null,
            ]);
            $this->refreshUnitStatus($contract->rental_unit_id);
            $this->logStatus($contract, $oldStatus, 'cancelled', $data['cancel_reason'] ?? 'Chủ trọ hủy hợp đồng');
        });

        return back()->with('success', 'Đã hủy hợp đồng.');
    }

    public function end(Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->status === 'active', 403);

        DB::transaction(function () use ($contract) {
            $oldStatus = $contract->status;
            $contract->update(['status' => 'ended', 'end_date' => $contract->end_date ?: now()->toDateString()]);
            $this->refreshUnitStatus($contract->rental_unit_id);
            $this->logStatus($contract, $oldStatus, 'ended', 'Chủ trọ kết thúc hợp đồng');
        });

        return back()->with('success', 'Đã kết thúc hợp đồng.');
    }

    public function liquidate(Request $request, Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless(in_array($contract->status, ['active', 'ended'], true), 403);

        $data = $request->validate(['liquidation_note' => ['nullable', 'string']]);

        DB::transaction(function () use ($contract, $data) {
            $oldStatus = $contract->status;
            $contract->update([
                'status' => 'liquidated',
                'liquidated_at' => now(),
                'liquidation_note' => $data['liquidation_note'] ?? $contract->liquidation_note,
            ]);
            $this->refreshUnitStatus($contract->rental_unit_id);
            $this->logStatus($contract, $oldStatus, 'liquidated', $data['liquidation_note'] ?? 'Thanh lý hợp đồng');
        });

        return back()->with('success', 'Đã thanh lý hợp đồng.');
    }

    public function createRenewal(Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->status === 'active', 403);

        $contract->load(['owner', 'property', 'rentalUnit', 'tenants', 'renewals']);

        return view('user.rental.contracts.renew', compact('contract'));
    }

    public function renew(Request $request, Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->status === 'active', 403);

        abort_if(
            $contract->renewals()->where('status', 'pending_tenant')->exists(),
            422,
            'Đang có đề xuất gia hạn chờ người thuê xác nhận.'
        );

        $data = $request->validate([
            'end_date' => ['required', 'date', 'after:' . ($contract->end_date?->toDateString() ?: $contract->start_date->toDateString())],
            'proposed_rent_price' => ['nullable', 'integer', 'min:0'],
            'proposed_deposit_amount' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($contract, $data) {
            ContractRenewal::create([
                'contract_id' => $contract->id,
                'old_end_date' => $contract->end_date,
                'new_end_date' => $data['end_date'],
                'proposed_rent_price' => $data['proposed_rent_price'] ?? null,
                'proposed_deposit_amount' => $data['proposed_deposit_amount'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => 'pending_tenant',
                'created_by' => auth()->id(),
            ]);

            $this->logStatus($contract, $contract->status, $contract->status, 'Gửi đề xuất gia hạn đến ' . $data['end_date']);
        });

        return redirect()->route('user.contracts.show', $contract)->with('success', 'Đã gửi đề xuất gia hạn cho người thuê xác nhận.');
    }

    public function acceptRenewal(ContractRenewal $renewal)
    {
        $contract = $renewal->contract()->with('rentalUnit')->firstOrFail();
        $this->authorizeTenantAction($contract);
        abort_unless($renewal->status === 'pending_tenant', 403);

        DB::transaction(function () use ($contract, $renewal) {
            $renewal->update([
                'status' => 'accepted',
                'tenant_decided_at' => now(),
            ]);

            $contract->update([
                'end_date' => $renewal->new_end_date,
                'rent_price' => $renewal->proposed_rent_price ?? $contract->rent_price,
                'deposit_amount' => $renewal->proposed_deposit_amount ?? $contract->deposit_amount,
            ]);

            $this->logStatus($contract, $contract->status, $contract->status, 'Người thuê đồng ý gia hạn đến ' . $renewal->new_end_date->format('Y-m-d'));
        });

        return back()->with('success', 'Bạn đã đồng ý gia hạn hợp đồng.');
    }

    public function rejectRenewal(Request $request, ContractRenewal $renewal)
    {
        $contract = $renewal->contract()->firstOrFail();
        $this->authorizeTenantAction($contract);
        abort_unless($renewal->status === 'pending_tenant', 403);

        $data = $request->validate([
            'tenant_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $renewal->update([
            'status' => 'rejected',
            'tenant_note' => $data['tenant_note'] ?? null,
            'tenant_decided_at' => now(),
        ]);

        $this->logStatus($contract, $contract->status, $contract->status, $data['tenant_note'] ?? 'Người thuê từ chối gia hạn');

        return back()->with('success', 'Bạn đã từ chối đề xuất gia hạn.');
    }

    public function destroy(Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->status === 'draft', 403, 'Chỉ được xóa hợp đồng nháp.');

        DB::transaction(function () use ($contract) {
            $unitId = $contract->rental_unit_id;
            $contract->tenants()->detach();
            $contract->delete();
            $this->refreshUnitStatus($unitId);
        });

        return back()->with('success', 'Đã xóa hợp đồng nháp.');
    }

    public function print(Contract $contract)
    {
        $this->authorizeContractView($contract);
        $contract->load(['owner', 'property', 'rentalUnit', 'tenants', 'files']);

        return view('user.rental.contracts.print', compact('contract'));
    }

    public function printRenewalAppendix(Contract $contract)
    {
        $this->authorizeContractView($contract);

        $contract->load(['owner', 'property', 'rentalUnit', 'tenants']);
        $renewal = $contract->renewals()->latest()->firstOrFail();

        return view('user.rental.contracts.renewal-print', compact('contract', 'renewal'));
    }

    public function printLiquidationMinutes(Contract $contract)
    {
        $this->authorizeContractView($contract);
        abort_unless($contract->status === 'liquidated' || $contract->liquidated_at, 404);

        $contract->load(['owner', 'property', 'rentalUnit', 'tenants']);

        return view('user.rental.contracts.liquidation-print', compact('contract'));
    }

    public function downloadPdf(Contract $contract)
    {
        $this->authorizeContractView($contract);

        $path = $contract->official_pdf_path
            ?: $contract->files()->where('type', 'pdf')->latest()->value('path');

        if (!$path || !Storage::disk('public')->exists($path)) {
            return back()->with('error', 'Hợp đồng chưa có file PDF.');
        }

        return Storage::disk('public')->download($path, $contract->contract_code . '.pdf');
    }

    private function contractList(Request $request, string $mode)
    {
        $keyword = trim((string) $request->q);
        $status = $request->status && in_array($request->status, self::MANAGED_STATUSES, true) ? $request->status : 'all';
        $propertyFilter = $request->input('property_id', 'all');
        $unitFilter = $request->input('rental_unit_id', 'all');
        $isMine = $mode === 'mine';

        $baseQuery = $isMine
            ? Contract::whereHas('tenants', fn ($q) => $this->whereCurrentUserTenant($q))
            : Contract::where('owner_id', auth()->id());

        $this->applyPropertyUnitFilters($baseQuery, $propertyFilter, $unitFilter);

        $contractCounts = $this->statusCounts($baseQuery);

        $contracts = Contract::with(['owner', 'property', 'rentalUnit', 'tenants', 'latestRenewal'])
            ->withCount(['invoices', 'renewals'])
            ->when($isMine, fn ($q) => $q->whereHas('tenants', fn ($t) => $this->whereCurrentUserTenant($t)))
            ->unless($isMine, fn ($q) => $q->where('owner_id', auth()->id()))
            ->tap(fn ($q) => $this->applyPropertyUnitFilters($q, $propertyFilter, $unitFilter))
            ->when($status === 'soon_expiring', fn ($q) => $q
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()]))
            ->when($status !== 'all' && $status !== 'soon_expiring', fn ($q) => $q->where('status', $status))
            ->when($keyword, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('contract_code', 'like', "%{$keyword}%")
                ->orWhereHas('rentalUnit', fn ($u) => $u->where('name', 'like', "%{$keyword}%")->orWhere('room_code', 'like', "%{$keyword}%"))
                ->orWhereHas('property', fn ($p) => $p->where('name', 'like', "%{$keyword}%"))
                ->orWhereHas('tenants', fn ($t) => $t->where('full_name', 'like', "%{$keyword}%"))))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        [$filterProperties, $filterUnits] = $this->contractFilterOptions($mode);

        return view('user.rental.contracts.index', compact(
            'contracts',
            'keyword',
            'status',
            'contractCounts',
            'mode',
            'propertyFilter',
            'unitFilter',
            'filterProperties',
            'filterUnits'
        ));
    }

    private function applyPropertyUnitFilters(Builder $query, string|int|null $propertyFilter, string|int|null $unitFilter): void
    {
        if ($propertyFilter && $propertyFilter !== 'all') {
            if ($propertyFilter === 'standalone') {
                $query->whereNull('property_id');
            } elseif (is_numeric($propertyFilter)) {
                $query->where('property_id', (int) $propertyFilter);
            }
        }

        if ($unitFilter && $unitFilter !== 'all' && is_numeric($unitFilter)) {
            $query->where('rental_unit_id', (int) $unitFilter);
        }
    }

    private function contractFilterOptions(string $mode): array
    {
        $contractQuery = Contract::query()
            ->when($mode === 'mine', fn ($q) => $q->whereHas('tenants', fn ($t) => $this->whereCurrentUserTenant($t)))
            ->when($mode !== 'mine', fn ($q) => $q->where('owner_id', auth()->id()));

        $propertyIds = (clone $contractQuery)
            ->whereNotNull('property_id')
            ->distinct()
            ->pluck('property_id');
        $unitIds = (clone $contractQuery)
            ->whereNotNull('rental_unit_id')
            ->distinct()
            ->pluck('rental_unit_id');

        $properties = RentalProperty::whereIn('id', $propertyIds)->orderBy('name')->get();
        $units = RentalUnit::with('property')->whereIn('id', $unitIds)->orderBy('name')->get();

        return [$properties, $units];
    }

    private function statusCounts(Builder $baseQuery): array
    {
        return [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'pending_confirmation' => (clone $baseQuery)->where('status', 'pending_confirmation')->count(),
            'active' => (clone $baseQuery)->where('status', 'active')->count(),
            'soon_expiring' => (clone $baseQuery)
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
                ->count(),
            'expired' => (clone $baseQuery)->where('status', 'expired')->count(),
            'ended' => (clone $baseQuery)->where('status', 'ended')->count(),
            'liquidated' => (clone $baseQuery)->where('status', 'liquidated')->count(),
        ];
    }

    private function formData(Contract $contract): array
    {
        $properties = RentalProperty::where('user_id', auth()->id())->orderBy('name')->get();
        $units = $this->ownerUnitQuery()
            ->with('property')
            ->where(function ($q) use ($contract) {
                $q->where('status', 'vacant')
                    ->when($contract->rental_unit_id, fn ($sub) => $sub->orWhere('id', $contract->rental_unit_id));
            })
            ->whereDoesntHave('contracts', fn ($q) => $q
                ->whereIn('status', self::ACTIVE_LIKE_STATUSES)
                ->when($contract->id, fn ($sub) => $sub->whereKeyNot($contract->id)))
            ->orderBy('name')
            ->get();
        $tenants = Tenant::where('owner_id', auth()->id())->orderBy('full_name')->get();

        return compact('contract', 'properties', 'units', 'tenants');
    }

    private function validated(Request $request, ?Contract $contract = null): array
    {
        return $request->validate([
            'rental_unit_id' => ['required', 'exists:rental_units,id'],
            'unit_area' => ['nullable', 'numeric', 'min:0'],
            'suggested_rent_price' => ['nullable', 'integer', 'min:0'],
            'tenant_ids' => ['nullable', 'array'],
            'tenant_ids.*' => ['exists:tenants,id'],
            'representative_tenant_id' => ['nullable', 'exists:tenants,id'],
            'new_tenant_name' => ['nullable', 'array'],
            'new_tenant_name.*' => ['nullable', 'string', 'max:255'],
            'new_tenant_phone' => ['nullable', 'array'],
            'new_tenant_phone.*' => ['nullable', 'string', 'max:30'],
            'new_tenant_email' => ['nullable', 'array'],
            'new_tenant_email.*' => ['nullable', 'email', 'max:255'],
            'new_tenant_identity' => ['nullable', 'array'],
            'new_tenant_identity.*' => ['nullable', 'string', 'max:50'],
            'new_tenant_permanent_address' => ['nullable', 'array'],
            'new_tenant_permanent_address.*' => ['nullable', 'string', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'rent_price' => ['required', 'integer', 'min:0'],
            'deposit_amount' => ['required', 'integer', 'min:0'],
            'bed_count' => ['nullable', 'integer', 'min:0'],
            'payment_cycle' => ['required', 'in:monthly,quarterly,yearly'],
            'payment_due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'utilities_included' => ['nullable', 'boolean'],
            'electricity_price' => ['nullable', 'integer', 'min:0'],
            'electricity_start_index' => ['nullable', 'numeric', 'min:0'],
            'electricity_billing_type' => ['nullable', 'in:by_index,fixed,per_person'],
            'electricity_meter_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'water_price' => ['nullable', 'integer', 'min:0'],
            'water_start_index' => ['nullable', 'numeric', 'min:0'],
            'water_billing_type' => ['nullable', 'in:by_index,fixed,per_person'],
            'water_meter_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'internet_amount' => ['nullable', 'integer', 'min:0'],
            'garbage_amount' => ['nullable', 'integer', 'min:0'],
            'parking_amount' => ['nullable', 'integer', 'min:0'],
            'other_service_amount' => ['nullable', 'integer', 'min:0'],
            'terms' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'contract_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'paper_contract_images' => ['nullable', 'array'],
            'paper_contract_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'handover_files' => ['nullable', 'array'],
            'handover_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'action' => ['nullable', 'in:draft,send'],
        ]);
    }

    private function prepareContractData(Request $request, array $data, ?Contract $contract = null): array
    {
        $data['utilities_included'] = $request->boolean('utilities_included');
        $data['internet_amount'] = $data['internet_amount'] ?? 0;
        $data['garbage_amount'] = $data['garbage_amount'] ?? 0;
        $data['parking_amount'] = $data['parking_amount'] ?? 0;
        $data['other_service_amount'] = $data['other_service_amount'] ?? 0;
        $data['terms'] = $data['terms'] ?: $this->defaultTerms();
        unset(
            $data['tenant_ids'],
            $data['representative_tenant_id'],
            $data['new_tenant_name'],
            $data['new_tenant_phone'],
            $data['new_tenant_email'],
            $data['new_tenant_identity'],
            $data['new_tenant_permanent_address'],
            $data['unit_area'],
            $data['suggested_rent_price'],
            $data['contract_pdf'],
            $data['paper_contract_images'],
            $data['handover_files'],
            $data['action']
        );

        foreach (['electricity_meter_image', 'water_meter_image'] as $field) {
            if (!$request->hasFile($field)) {
                unset($data[$field]);
                continue;
            }

            if ($contract?->{$field}) {
                Storage::disk('public')->delete($contract->{$field});
            }

            $data[$field] = $request->file($field)->store('contracts/meters', 'public');
        }

        if ($data['utilities_included']) {
            $data['electricity_start_index'] = 0;
            $data['electricity_price'] = 0;
            $data['electricity_billing_type'] = 'by_index';
            $data['water_start_index'] = 0;
            $data['water_price'] = 0;
            $data['water_billing_type'] = 'by_index';
        } else {
            $data['electricity_start_index'] = $data['electricity_start_index'] ?? 0;
            $data['electricity_price'] = $data['electricity_price'] ?? 0;
            $data['electricity_billing_type'] = $data['electricity_billing_type'] ?? 'by_index';
            $data['water_start_index'] = $data['water_start_index'] ?? 0;
            $data['water_price'] = $data['water_price'] ?? 0;
            $data['water_billing_type'] = $data['water_billing_type'] ?? 'by_index';
        }

        return $data;
    }

    private function updateUnitSnapshot(RentalUnit $unit, array &$data): void
    {
        $unitUpdates = [];

        if (array_key_exists('unit_area', $data) && $data['unit_area'] !== null && $data['unit_area'] !== '') {
            $unitUpdates['area'] = $data['unit_area'];
        }

        if (!empty($data['suggested_rent_price'])) {
            $unitUpdates['base_price'] = $data['suggested_rent_price'];
            if (empty($data['rent_price'])) {
                $data['rent_price'] = $data['suggested_rent_price'];
            }
        }

        if ($unitUpdates) {
            $unit->update($unitUpdates);
        }
    }

    private function tenantIds(Request $request): array
    {
        $ids = Tenant::where('owner_id', auth()->id())
            ->whereIn('id', array_map('intval', $request->input('tenant_ids', [])))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ((array) $request->input('new_tenant_name', []) as $index => $name) {
            $name = trim((string) $name);
            $phone = trim((string) data_get($request->input('new_tenant_phone', []), $index));
            if ($name === '' || $phone === '') {
                continue;
            }

            $email = trim((string) data_get($request->input('new_tenant_email', []), $index));
            $tenant = Tenant::create([
                'owner_id' => auth()->id(),
                'user_id' => $this->matchedUserId($phone, $email ?: null),
                'full_name' => $name,
                'phone' => $phone,
                'email' => $email ?: null,
                'identity_number' => trim((string) data_get($request->input('new_tenant_identity', []), $index)) ?: null,
                'permanent_address' => trim((string) data_get($request->input('new_tenant_permanent_address', []), $index)) ?: null,
            ]);

            $ids[] = $tenant->id;
        }

        Tenant::where('owner_id', auth()->id())
            ->whereIn('id', $ids)
            ->whereNull('user_id')
            ->get()
            ->each(function (Tenant $tenant) {
                $userId = $this->matchedUserId($tenant->phone, $tenant->email);
                if ($userId) {
                    $tenant->update(['user_id' => $userId]);
                }
            });

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function representativeId(array $data, array $tenantIds): int
    {
        $representativeId = (int) ($data['representative_tenant_id'] ?? 0);
        if ($representativeId === 0) {
            $representativeId = (int) $tenantIds[0];
        }

        abort_unless(in_array($representativeId, $tenantIds, true), 422, 'Người đại diện phải nằm trong danh sách khách thuê.');

        return $representativeId;
    }

    private function syncTenants(Contract $contract, array $tenantIds, int $representativeId): void
    {
        $sync = [];
        foreach ($tenantIds as $tenantId) {
            $sync[$tenantId] = [
                'role' => ((int) $tenantId === $representativeId) ? 'representative' : 'member',
                'confirmation_status' => 'pending',
            ];
        }

        $contract->tenants()->sync($sync);
    }

    private function storeContractFiles(Request $request, Contract $contract): void
    {
        if ($request->hasFile('contract_pdf')) {
            $this->storeOneContractFile($contract, $request->file('contract_pdf'), 'pdf');
        }

        foreach ((array) $request->file('paper_contract_images', []) as $file) {
            $this->storeOneContractFile($contract, $file, 'paper_image');
        }

        foreach ((array) $request->file('handover_files', []) as $file) {
            $this->storeOneContractFile($contract, $file, 'handover');
        }
    }

    private function storeOneContractFile(Contract $contract, $file, string $type): void
    {
        ContractFile::create([
            'contract_id' => $contract->id,
            'uploaded_by' => auth()->id(),
            'type' => $type,
            'path' => $file->store("contracts/{$contract->id}", 'public'),
            'original_name' => $file->getClientOriginalName(),
        ]);
    }

    private function fillContractFromUnit(Contract $contract, RentalUnit $unit): void
    {
        $contract->property_id = $unit->property_id;
        $contract->rental_unit_id = $unit->id;
        $contract->rent_price = $unit->base_price;
        $contract->deposit_amount = $unit->deposit_amount ?? 0;
        $contract->electricity_price = $unit->electricity_price ?? 0;
        $contract->water_price = $unit->water_price ?? 0;
        $contract->electricity_start_index = $unit->current_electricity_index ?? 0;
        $contract->water_start_index = $unit->current_water_index ?? 0;
        $contract->other_service_amount = $unit->service_price ?? 0;
    }

    private function ownerUnitQuery(): Builder
    {
        return RentalUnit::query()
            ->where('status', '!=', 'inactive')
            ->where(function ($q) {
                $q->where('user_id', auth()->id())
                    ->orWhereHas('property', fn ($p) => $p->where('user_id', auth()->id()));
            });
    }

    private function generateContractCode(): string
    {
        $prefix = 'HD' . now()->format('ymd');
        $count = Contract::whereDate('created_at', today())->count() + 1;

        do {
            $code = $prefix . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $count++;
        } while (Contract::where('contract_code', $code)->exists());

        return $code;
    }

    private function refreshUnitStatus(?int $unitId): void
    {
        if (!$unitId) {
            return;
        }

        $unit = RentalUnit::find($unitId);
        if (!$unit) {
            return;
        }

        app(RentalStatusService::class)->refreshUnit($unit);
    }

    private function logStatus(Contract $contract, ?string $from, string $to, ?string $note = null): void
    {
        ContractStatusLog::create([
            'contract_id' => $contract->id,
            'actor_id' => auth()->id(),
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    private function authorizeContract(Contract $contract): void
    {
        abort_unless($contract->owner_id === auth()->id() || auth()->user()?->hasRole('admin'), 403);
    }

    private function authorizeContractView(Contract $contract): void
    {
        abort_unless(
            $contract->owner_id === auth()->id()
                || $this->isCurrentUserTenant($contract)
                || auth()->user()?->hasRole('admin'),
            403
        );
    }

    private function authorizeTenantAction(Contract $contract): void
    {
        abort_unless($this->isCurrentUserTenant($contract), 403);
    }

    private function isCurrentUserTenant(Contract $contract): bool
    {
        return $contract->tenants()
            ->where(fn ($q) => $this->whereCurrentUserTenant($q))
            ->exists();
    }

    private function whereCurrentUserTenant($query): void
    {
        $user = auth()->user();
        $email = $user?->email ? mb_strtolower(trim($user->email)) : null;
        $phoneDigits = $user?->phone ? preg_replace('/\D+/', '', $user->phone) : null;

        $query->where(function ($sub) use ($user, $email, $phoneDigits) {
            $sub->where('tenants.user_id', $user->id);

            if ($email) {
                $sub->orWhereRaw('LOWER(tenants.email) = ?', [$email]);
            }

            if ($phoneDigits) {
                $sub->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(tenants.phone, ' ', ''), '.', ''), '-', ''), '+', '') = ?", [$phoneDigits]);
            }
        });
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

    private function defaultTerms(): string
    {
        return "1. Bên thuê sử dụng phòng đúng mục đích để ở, giữ gìn tài sản và an ninh trật tự.\n"
            . "2. Bên thuê thanh toán tiền thuê, tiền cọc và các khoản dịch vụ đúng hạn theo thỏa thuận.\n"
            . "3. Giá điện, nước và dịch vụ được tính theo chỉ số hoặc mức phí ghi trong hợp đồng.\n"
            . "4. Mọi hư hỏng do lỗi của bên thuê phải được thông báo và bồi thường theo thực tế.\n"
            . "5. Hai bên chỉ thay đổi nội dung hợp đồng bằng phụ lục hoặc thỏa thuận có xác nhận.\n"
            . "6. Khi chấm dứt hợp đồng, hai bên đối chiếu công nợ, bàn giao phòng và lập biên bản thanh lý.";
    }
}
