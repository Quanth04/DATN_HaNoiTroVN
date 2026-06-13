@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-pencil-square text-success"></i> Sửa nhà trọ</div>
</div>

<form method="POST" action="{{ route('user.rental-properties.update', $property) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('user.rental.properties._form')
</form>
@endsection
