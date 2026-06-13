@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-pencil-square text-success"></i> Sửa khách thuê</div>
</div>

<form method="POST" action="{{ route('user.tenants.update', $tenant) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('user.rental.tenants._form')
</form>
@endsection
