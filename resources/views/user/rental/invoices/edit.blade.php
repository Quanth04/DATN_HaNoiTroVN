@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-pencil-square text-success"></i> Sửa hóa đơn</div>
</div>

<form method="POST" action="{{ route('user.invoices.update', $invoice) }}">
    @csrf
    @method('PUT')
    @include('user.rental.invoices._form')
</form>
@endsection
