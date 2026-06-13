@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-plus-circle text-success"></i> Thêm nhà trọ</div>
</div>

<form method="POST" action="{{ route('user.rental-properties.store') }}" enctype="multipart/form-data">
    @csrf
    @include('user.rental.properties._form')
</form>
@endsection
