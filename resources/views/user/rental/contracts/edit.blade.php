@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-pencil-square text-success"></i> Sửa hợp đồng nháp</div>
</div>

<form method="POST" action="{{ route('user.contracts.update', $contract) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('user.rental.contracts._form')
</form>
@endsection
