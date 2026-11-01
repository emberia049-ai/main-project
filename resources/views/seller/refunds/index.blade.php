@extends('seller.layouts.app')
@section('panel_content')
<div class="card">
    <div class="card-header"><h1 class="fs-20 mb-0">Refund reviews</h1></div>
    <div class="card-body">
        @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
        <p>Your response contributes to case review. Final approval, seller funding and payment are separate steps.</p>
        <div class="table-responsive"><table class="table">
            <thead><tr><th scope="col">Request</th><th scope="col">Order</th><th scope="col">Buyer reason</th><th scope="col">Your response</th><th scope="col">Review</th></tr></thead>
            <tbody>@forelse($refunds as $refund)<tr>
                <td>#{{ $refund->id }}</td><td>{{ $refund->order->code ?? 'Order unavailable' }}</td><td>{{ $refund->reason }}</td>
                <td>{{ ['Awaiting response', 'Supported', 'Not supported'][$refund->seller_approval] ?? 'Needs review' }}</td>
                <td><a href="{{ route('seller.reason_show', $refund->id) }}">Review request #{{ $refund->id }}</a></td>
            </tr>@empty<tr><td colspan="5">No refund requests need your review.</td></tr>@endforelse</tbody>
        </table></div>
        {{ $refunds->links() }}
    </div>
</div>
@endsection
