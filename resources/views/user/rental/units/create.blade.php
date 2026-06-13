@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-plus-circle text-success"></i> Thêm phòng</div>
</div>

<form method="POST" action="{{ route('user.rental-units.store') }}">
    @csrf
    @include('user.rental.units._form')
</form>
@endsection
