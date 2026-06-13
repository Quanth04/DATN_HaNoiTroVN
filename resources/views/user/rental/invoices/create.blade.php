@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-receipt text-success"></i> Tạo hóa đơn</div>
</div>

<form method="POST" action="{{ route('user.invoices.store') }}">
    @csrf
    @include('user.rental.invoices._form')
</form>
@endsection
