@extends('layouts.user.app')

@section('content')
<div class="rm-head">
    <div class="rm-title"><i class="bi bi-file-earmark-plus text-success"></i> Tạo hợp đồng</div>
</div>

<form method="POST" action="{{ route('user.contracts.store') }}" enctype="multipart/form-data">
    @csrf
    @include('user.rental.contracts._form')
</form>
@endsection
