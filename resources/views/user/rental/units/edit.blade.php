@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-pencil-square text-success"></i> Sửa phòng</div>
</div>

<form method="POST" action="{{ route('user.rental-units.update', $unit) }}">
    @csrf
    @method('PUT')
    @include('user.rental.units._form')
</form>
@endsection
