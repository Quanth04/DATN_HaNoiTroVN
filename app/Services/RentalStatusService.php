<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\RentalUnit;

class RentalStatusService
{
    public function syncOwner(int $ownerId): void
    {
        $today = now()->toDateString();

        $expiredUnitIds = Contract::where('owner_id', $ownerId)
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->pluck('rental_unit_id')
            ->unique()
            ->values();

        Contract::where('owner_id', $ownerId)
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->update(['status' => 'expired']);

        Invoice::where('owner_id', $ownerId)
            ->where('status', 'unpaid')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'overdue']);

        $units = RentalUnit::with(['activeContract.invoices', 'contracts'])
            ->where(fn ($q) => $q
                ->where('user_id', $ownerId)
                ->orWhereHas('property', fn ($property) => $property->where('user_id', $ownerId)))
            ->get();

        foreach ($units as $unit) {
            $this->refreshUnit($unit);
        }

        foreach ($expiredUnitIds as $unitId) {
            $unit = RentalUnit::find($unitId);
            if ($unit) {
                $this->refreshUnit($unit);
            }
        }
    }

    public function refreshUnit(RentalUnit $unit): void
    {
        if (in_array($unit->status, ['maintenance', 'inactive'], true)) {
            return;
        }

        $activeContract = $unit->activeContract()->with('invoices')->first();

        if (!$activeContract) {
            $status = $unit->status === 'reserved' ? 'reserved' : 'vacant';
            $this->updateIfChanged($unit, $status);
            return;
        }

        $hasDebt = $activeContract->invoices()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where(function ($q) {
                $q->where('debt_amount', '>', 0)
                    ->orWhere('status', 'overdue');
            })
            ->exists();

        if ($hasDebt) {
            $this->updateIfChanged($unit, 'debt');
            return;
        }

        $isSoonExpiring = $activeContract->end_date
            && $activeContract->end_date->toDateString() >= now()->toDateString()
            && $activeContract->end_date->toDateString() <= now()->addDays(30)->toDateString();

        $this->updateIfChanged($unit, $isSoonExpiring ? 'soon_expiring' : 'occupied');
    }

    private function updateIfChanged(RentalUnit $unit, string $status): void
    {
        if ($unit->status !== $status) {
            $unit->update(['status' => $status]);
        }
    }
}
