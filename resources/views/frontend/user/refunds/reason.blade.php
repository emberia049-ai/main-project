@extends('frontend.layouts.user_panel')
@section('panel_content')
<div class="card rounded-0 shadow-none border">
    <div class="card-header"><h1 class="fs-20 mb-0">Refund request #{{ $refund->id }}</h1></div>
    <div class="card-body">
        <p>{{ $refund->reject_reason ?: 'No rejection reason has been recorded.' }}</p>
        <a href="{{ route('customer_refund_request') }}" class="btn btn-light">Back to my requests</a>
    </div>
</div>
@endsection
