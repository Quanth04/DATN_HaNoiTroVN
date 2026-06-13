<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Services\RentalStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request, RentalStatusService $rentalStatusService)
    {
        $rentalStatusService->syncOwner(auth()->id());

        $keyword = trim((string) $request->q);
        $status = $request->status;
        $month = $request->month;
        $year = $request->year;

        $baseQuery = Invoice::where('owner_id', auth()->id());

        $invoiceCounts = [
            'all' => (clone $baseQuery)->count(),
            'unpaid' => (clone $baseQuery)->where('status', 'unpaid')->count(),
            'overdue' => (clone $baseQuery)->where('status', 'overdue')->count(),
            'paid' => (clone $baseQuery)->where('status', 'paid')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $invoiceSummary = [
            'total' => (clone $baseQuery)->where('status', '!=', 'cancelled')->sum('total_amount'),
            'paid' => (clone $baseQuery)->where('status', 'paid')->sum('paid_amount'),
            'debt' => (clone $baseQuery)->whereNotIn('status', ['paid', 'cancelled'])->sum('debt_amount'),
        ];

        $invoices = Invoice::with(['contract.tenants', 'rentalUnit.property'])
            ->where('owner_id', auth()->id())
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->where('month', $month))
            ->when($year, fn ($q) => $q->where('year', $year))
            ->when($keyword, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('invoice_code', 'like', "%{$keyword}%")
                ->orWhereHas('rentalUnit', fn ($u) => $u->where('name', 'like', "%{$keyword}%"))
                ->orWhereHas('contract.tenants', fn ($t) => $t->where('full_name', 'like', "%{$keyword}%"))))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('user.rental.invoices.index', compact('invoices', 'keyword', 'status', 'month', 'year', 'invoiceCounts', 'invoiceSummary'));
    }

    public function create()
    {
        return view('user.rental.invoices.create', [
            'invoice' => new Invoice(['month' => now()->month, 'year' => now()->year]),
            'contracts' => $this->activeContracts(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $contract = Contract::with('rentalUnit')
            ->where('owner_id', auth()->id())
            ->where('status', 'active')
            ->findOrFail($data['contract_id']);

        $exists = Invoice::where('contract_id', $contract->id)
            ->where('month', $data['month'])
            ->where('year', $data['year'])
            ->where('status', '!=', 'cancelled')
            ->exists();
        abort_if($exists, 422, 'Đã có hóa đơn tháng này cho hợp đồng.');

        $invoice = Invoice::create($this->invoicePayload($data, $contract));
        app(RentalStatusService::class)->refreshUnit($invoice->rentalUnit);

        return redirect()->route('user.invoices.index')->with('success', 'Đã tạo hóa đơn.');
    }

    public function edit(Invoice $invoice)
    {
        $this->authorizeInvoice($invoice);
        abort_if($invoice->status === 'paid', 422, 'Không sửa hóa đơn đã thanh toán.');

        return view('user.rental.invoices.edit', [
            'invoice' => $invoice,
            'contracts' => $this->activeContracts($invoice->contract_id),
        ]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->authorizeInvoice($invoice);
        abort_if($invoice->status === 'paid', 422, 'Không sửa hóa đơn đã thanh toán.');

        $data = $this->validated($request);
        $contract = Contract::with('rentalUnit')
            ->where('owner_id', auth()->id())
            ->findOrFail($data['contract_id']);

        $exists = Invoice::where('contract_id', $contract->id)
            ->where('month', $data['month'])
            ->where('year', $data['year'])
            ->where('status', '!=', 'cancelled')
            ->whereKeyNot($invoice->id)
            ->exists();
        abort_if($exists, 422, 'Đã có hóa đơn tháng này cho hợp đồng.');

        $invoice->update($this->invoicePayload($data, $contract, $invoice->invoice_code));
        app(RentalStatusService::class)->refreshUnit($invoice->rentalUnit);

        return redirect()->route('user.invoices.index')->with('success', 'Đã cập nhật hóa đơn.');
    }

    public function markPaid(Invoice $invoice)
    {
        $this->authorizeInvoice($invoice);

        if ($invoice->status !== 'paid') {
            $invoice->update([
                'status' => 'paid',
                'paid_amount' => $invoice->total_amount,
                'debt_amount' => 0,
                'paid_at' => now(),
            ]);
            app(RentalStatusService::class)->refreshUnit($invoice->rentalUnit);
        }

        return back()->with('success', 'Đã đánh dấu hóa đơn đã thanh toán.');
    }

    public function destroy(Invoice $invoice)
    {
        $this->authorizeInvoice($invoice);

        if ($invoice->status === 'paid') {
            return back()->with('error', 'Không xóa hóa đơn đã thanh toán.');
        }

        $invoice->update(['status' => 'cancelled']);
        app(RentalStatusService::class)->refreshUnit($invoice->rentalUnit);

        return back()->with('success', 'Đã hủy hóa đơn.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'contract_id' => ['required', 'exists:contracts,id'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'electricity_old_index' => ['nullable', 'numeric', 'min:0'],
            'electricity_new_index' => ['nullable', 'numeric', 'min:0', 'gte:electricity_old_index'],
            'water_old_index' => ['nullable', 'numeric', 'min:0'],
            'water_new_index' => ['nullable', 'numeric', 'min:0', 'gte:water_old_index'],
            'internet_amount' => ['nullable', 'integer', 'min:0'],
            'garbage_amount' => ['nullable', 'integer', 'min:0'],
            'parking_amount' => ['nullable', 'integer', 'min:0'],
            'other_amount' => ['nullable', 'integer', 'min:0'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:unpaid,paid,overdue,cancelled'],
            'payment_note' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
        ]);
    }

    private function invoicePayload(array $data, Contract $contract, ?string $code = null): array
    {
        $unit = $contract->rentalUnit;
        $electricUsed = max(0, (float) ($data['electricity_new_index'] ?? 0) - (float) ($data['electricity_old_index'] ?? 0));
        $waterUsed = max(0, (float) ($data['water_new_index'] ?? 0) - (float) ($data['water_old_index'] ?? 0));
        $roomAmount = (int) $contract->rent_price;
        $electricityAmount = $contract->utilities_included
            ? 0
            : (int) round($electricUsed * (int) ($contract->electricity_price ?? $unit->electricity_price ?? 0));
        $waterAmount = $contract->utilities_included
            ? 0
            : (int) round($waterUsed * (int) ($contract->water_price ?? $unit->water_price ?? 0));
        $serviceAmount = (int) ($unit->service_price ?? 0);
        $internetAmount = (int) ($data['internet_amount'] ?? $contract->internet_amount ?? 0);
        $garbageAmount = (int) ($data['garbage_amount'] ?? $contract->garbage_amount ?? 0);
        $parkingAmount = (int) ($data['parking_amount'] ?? $contract->parking_amount ?? 0);
        $otherAmount = (int) ($data['other_amount'] ?? 0);
        $discountAmount = (int) ($data['discount_amount'] ?? 0);
        $totalAmount = max(0, $roomAmount + $electricityAmount + $waterAmount + $serviceAmount + $internetAmount + $garbageAmount + $parkingAmount + $otherAmount - $discountAmount);
        $paidAmount = (int) ($data['paid_amount'] ?? 0);

        if (($data['status'] ?? null) === 'paid' && $paidAmount === 0) {
            $paidAmount = $totalAmount;
        }

        return [
            'owner_id' => auth()->id(),
            'contract_id' => $contract->id,
            'rental_unit_id' => $contract->rental_unit_id,
            'invoice_code' => $code ?: $this->generateInvoiceCode(),
            'month' => (int) $data['month'],
            'year' => (int) $data['year'],
            'room_amount' => $roomAmount,
            'electricity_old_index' => $data['electricity_old_index'] ?? null,
            'electricity_new_index' => $data['electricity_new_index'] ?? null,
            'electricity_amount' => $electricityAmount,
            'water_old_index' => $data['water_old_index'] ?? null,
            'water_new_index' => $data['water_new_index'] ?? null,
            'water_amount' => $waterAmount,
            'service_amount' => $serviceAmount,
            'internet_amount' => $internetAmount,
            'garbage_amount' => $garbageAmount,
            'parking_amount' => $parkingAmount,
            'other_amount' => $otherAmount,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount,
            'debt_amount' => max(0, $totalAmount - $paidAmount),
            'paid_amount' => $paidAmount,
            'status' => $data['status'] ?? 'unpaid',
            'due_date' => $data['due_date'] ?? null,
            'paid_at' => ($data['status'] ?? null) === 'paid' ? now() : null,
            'payment_note' => $data['payment_note'] ?? null,
            'note' => $data['note'] ?? null,
        ];
    }

    private function activeContracts(?int $includeId = null)
    {
        return Contract::with(['rentalUnit.property', 'tenants'])
            ->where('owner_id', auth()->id())
            ->where(function ($q) use ($includeId) {
                $q->where('status', 'active');

                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderByDesc('created_at')
            ->get();
    }

    private function generateInvoiceCode(): string
    {
        do {
            $code = 'HDON' . now()->format('ymd') . strtoupper(Str::random(5));
        } while (Invoice::where('invoice_code', $code)->exists());

        return $code;
    }

    private function authorizeInvoice(Invoice $invoice): void
    {
        abort_unless($invoice->owner_id === auth()->id() || auth()->user()?->hasRole('admin'), 403);
    }
}
