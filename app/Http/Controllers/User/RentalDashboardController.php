<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\RentalProperty;
use App\Models\RentalUnit;
use App\Models\Tenant;
use App\Services\RentalStatusService;
use Carbon\Carbon;

class RentalDashboardController extends Controller
{
    public function index(RentalStatusService $rentalStatusService)
    {
        $ownerId = auth()->id();
        $rentalStatusService->syncOwner($ownerId);

        $today = now()->toDateString();
        $soonDate = now()->addDays(30)->toDateString();
        $ownedUnits = fn () => RentalUnit::where(fn ($q) => $q
            ->where('user_id', $ownerId)
            ->orWhereHas('property', fn ($property) => $property->where('user_id', $ownerId)));

        $stats = [
            'properties' => RentalProperty::where('user_id', $ownerId)->count(),
            'units' => $ownedUnits()->count(),
            'vacant_units' => $ownedUnits()->where('status', 'vacant')->count(),
            'occupied_units' => $ownedUnits()->where('status', 'occupied')->count(),
            'tenants' => Tenant::where('owner_id', $ownerId)->count(),
            'active_contracts' => Contract::where('owner_id', $ownerId)->where('status', 'active')->count(),
            'soon_expiring' => Contract::where('owner_id', $ownerId)
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [$today, $soonDate])
                ->count(),
            'unpaid_invoices' => Invoice::where('owner_id', $ownerId)->whereIn('status', ['unpaid', 'overdue'])->count(),
            'debt_amount' => Invoice::where('owner_id', $ownerId)
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->sum('debt_amount'),
            'revenue_this_month' => Invoice::where('owner_id', $ownerId)
                ->where('status', 'paid')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('paid_amount'),
        ];

        $revenueRows = Invoice::query()
            ->selectRaw('YEAR(COALESCE(paid_at, created_at)) as y, MONTH(COALESCE(paid_at, created_at)) as m, SUM(paid_amount) as total')
            ->where('owner_id', $ownerId)
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('y', 'm')
            ->orderBy('y')
            ->orderBy('m')
            ->get()
            ->keyBy(fn ($row) => sprintf('%04d-%02d', $row->y, $row->m));

        $revenueChart = collect(range(5, 0))->map(function (int $offset) use ($revenueRows) {
            $date = Carbon::now()->subMonths($offset);
            $key = $date->format('Y-m');

            return [
                'label' => $date->format('m/Y'),
                'total' => (int) optional($revenueRows->get($key))->total,
            ];
        });

        $maxRevenue = max(1, $revenueChart->max('total'));

        $latestContracts = Contract::with(['property', 'rentalUnit', 'tenants'])
            ->where('owner_id', $ownerId)
            ->latest()
            ->limit(6)
            ->get();

        $debtInvoices = Invoice::with(['contract.tenants', 'rentalUnit.property'])
            ->where('owner_id', $ownerId)
            ->where('debt_amount', '>', 0)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->orderByDesc('debt_amount')
            ->limit(6)
            ->get();

        $propertySummaries = RentalProperty::withCount([
                'rentalUnits',
                'rentalUnits as vacant_units_count' => fn ($q) => $q->where('status', 'vacant'),
                'rentalUnits as occupied_units_count' => fn ($q) => $q->where('status', 'occupied'),
            ])
            ->where('user_id', $ownerId)
            ->latest()
            ->limit(5)
            ->get();

        return view('user.rental.dashboard.index', compact(
            'stats',
            'revenueChart',
            'maxRevenue',
            'latestContracts',
            'debtInvoices',
            'propertySummaries'
        ));
    }
}
