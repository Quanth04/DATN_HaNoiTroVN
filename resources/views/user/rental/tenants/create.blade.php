@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-person-plus text-success"></i> Thêm khách thuê</div>
</div>

<form method="POST" action="{{ route('user.tenants.store') }}" enctype="multipart/form-data">
    @csrf
    @include('user.rental.tenants._form')
</form>
@endsection
