@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $genderLabels = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'];
@endphp

<div class="rm-head">
    <div class="rm-title"><i class="bi bi-people text-success"></i> Quản lý khách thuê</div>
    <a href="{{ route('user.tenants.create') }}" class="rm-btn primary"><i class="bi bi-person-plus"></i> Thêm khách thuê</a>
</div>

<form class="rm-filter" method="GET">
    <input class="form-control" name="q" value="{{ $keyword }}" placeholder="Tìm tên, SĐT, CCCD">

    <select class="form-select" name="property_id">
        <option value="">Tất cả nhà trọ</option>
        @foreach($properties as $property)
            <option value="{{ $property->id }}" @selected($propertyId === $property->id)>{{ $property->name }}</option>
        @endforeach
    </select>

    <select class="form-select" name="rental_unit_id">
        <option value="">Tất cả phòng</option>
        @foreach($units as $unit)
            <option value="{{ $unit->id }}" data-property="{{ $unit->property_id }}" @selected($unitId === $unit->id)>
                {{ $unit->property?->name }} - {{ $unit->name }}
            </option>
        @endforeach
    </select>

    <select class="form-select" name="temporary_residence">
        <option value="">Tất cả tạm trú</option>
        <option value="registered" @selected($residence === 'registered')>Đã đăng ký tạm trú</option>
        <option value="unregistered" @selected($residence === 'unregistered')>Chưa đăng ký tạm trú</option>
    </select>

    <button class="rm-btn blue" type="submit"><i class="bi bi-search"></i> Lọc</button>
    <a class="rm-btn gray" href="{{ route('user.tenants.index') }}">Đặt lại</a>
</form>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
    <span class="rm-badge blue" style="padding:9px 13px">Tất cả {{ $tenantCounts['all'] ?? 0 }}</span>
    <span class="rm-badge green" style="padding:9px 13px">Đang thuê {{ $tenantCounts['active'] ?? 0 }}</span>
    <span class="rm-badge orange" style="padding:9px 13px">Đại diện {{ $tenantCounts['representative'] ?? 0 }}</span>
    <span class="rm-badge green" style="padding:9px 13px">Đã tạm trú {{ $tenantCounts['registered'] ?? 0 }}</span>
    <span class="rm-badge gray" style="padding:9px 13px">Chưa tạm trú {{ $tenantCounts['unregistered'] ?? 0 }}</span>
</div>

<div class="rm-card rm-table-wrap">
    <table class="rm-table">
        <thead>
            <tr>
                <th>Khách thuê</th>
                <th>Liên hệ</th>
                <th>CCCD</th>
                <th>Đang thuê</th>
                <th>Vai trò</th>
                <th>Tạm trú</th>
                <th>Người thân</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse($tenants as $tenant)
            @php
                $active = $tenant->activeContracts->first();
                $role = $active?->pivot?->role;
            @endphp
            <tr>
                <td>
                    <strong>{{ $tenant->full_name }}</strong>
                    <br>
                    <small>
                        {{ $genderLabels[$tenant->gender] ?? 'Chưa rõ' }}
                        @if($tenant->date_of_birth)
                            · {{ $tenant->date_of_birth->format('d/m/Y') }}
                        @endif
                    </small>
                    @if($tenant->occupation)
                        <br><small>{{ $tenant->occupation }}</small>
                    @endif
                </td>
                <td>
                    {{ $tenant->phone }}
                    <br><small>{{ $tenant->email ?: '-' }}</small>
                </td>
                <td>
                    {{ $tenant->identity_number ?: '-' }}
                    @if($tenant->identity_front_image || $tenant->identity_back_image)
                        <br>
                        <small>
                            @if($tenant->identity_front_image)
                                <a href="{{ asset('storage/' . $tenant->identity_front_image) }}" target="_blank">Mặt trước</a>
                            @endif
                            @if($tenant->identity_back_image)
                                {{ $tenant->identity_front_image ? ' · ' : '' }}
                                <a href="{{ asset('storage/' . $tenant->identity_back_image) }}" target="_blank">Mặt sau</a>
                            @endif
                        </small>
                    @endif
                </td>
                <td>
                    {{ $active?->rentalUnit?->property?->name ?? '-' }}
                    @if($active)
                        <br><small>{{ $active->rentalUnit?->name }} · {{ $active->contract_code }}</small>
                    @endif
                </td>
                <td>
                    @if($active)
                        <span class="rm-badge {{ $role === 'representative' ? 'blue' : 'gray' }}">
                            {{ $role === 'representative' ? 'Đại diện' : 'Người ở cùng' }}
                        </span>
                    @else
                        -
                    @endif
                </td>
                <td>
                    <span class="rm-badge {{ $tenant->temporary_residence_registered ? 'green' : 'gray' }}">
                        {{ $tenant->temporary_residence_registered ? 'Đã đăng ký' : 'Chưa' }}
                    </span>
                </td>
                <td>
                    {{ $tenant->emergency_contact_name ?: '-' }}
                    @if($tenant->emergency_contact_phone)
                        <br><small>{{ $tenant->emergency_contact_relationship ?: 'Liên hệ' }} · {{ $tenant->emergency_contact_phone }}</small>
                    @endif
                </td>
                <td>
                    <div class="rm-actions">
                        <a class="rm-btn gray" href="{{ route('user.tenants.edit', $tenant) }}"><i class="bi bi-pencil"></i> Sửa</a>
                        <form method="POST" action="{{ route('user.tenants.destroy', $tenant) }}" onsubmit="return confirm('Xóa khách thuê này?')">
                            @csrf
                            @method('DELETE')
                            <button class="rm-btn red" type="submit"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="rm-empty">Chưa có khách thuê nào. Hãy thêm khách thuê trước khi lập hợp đồng.</div>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $tenants->links() }}

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const propertySelect = document.querySelector('[name="property_id"]');
    const unitSelect = document.querySelector('[name="rental_unit_id"]');

    function filterUnits() {
        const propertyId = propertySelect?.value || '';
        unitSelect?.querySelectorAll('option[data-property]').forEach(option => {
            option.hidden = propertyId && option.dataset.property !== propertyId;
        });
    }

    propertySelect?.addEventListener('change', function () {
        if (unitSelect) {
            unitSelect.value = '';
        }
        filterUnits();
    });

    filterUnits();
});
</script>
@endpush
@endsection
