@extends('frontend.layouts.user_panel')
@section('panel_content')
<div class="card rounded-0 shadow-none border">
    <div class="card-header"><h1 class="fs-20 mb-0">My refund requests</h1></div>
    <div class="card-body">
        @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
        <p class="text-secondary">Requests are reviewed before any refund can be approved, funded or paid.</p>
        <div class="table-responsive"><table class="table">
            <thead><tr><th scope="col">Request</th><th scope="col">Order</th><th scope="col">Reason</th><th scope="col">Review status</th><th scope="col">Refund progress</th></tr></thead>
            <tbody>@forelse($refunds as $refund)<tr>
                <td>#{{ $refund->id }}</td><td>{{ $refund->order->code ?? 'Order unavailable' }}</td>
                <td>{{ $refund->reason }}</td>
                <td>@if($refund->refund_status == 2)<a href="{{ route('reject_reason_show', $refund->id) }}">View rejection reason</a>@elseif($refund->refund_status == 1)Approved in existing records@else Under review @endif</td>
                @php
                    $progress = app(\App\Services\RefundAllowance::class)->summary($refund);
                    $labels = ['review_required' => 'Awaiting monetary eligibility review', 'reserved' => 'Review allowance held', 'funding_pending' => 'Approved; awaiting seller funds', 'funded' => 'Seller funding verified', 'submitted' => 'Refund sent; awaiting confirmation', 'outcome_unknown' => 'Payment outcome under investigation', 'confirmed' => 'Refund confirmed', 'released' => 'Allowance released'];
                @endphp
                <td>{{ $labels[$progress['state']] ?? 'Under investigation' }}</td>
            </tr>@empty<tr><td colspan="5">You have no refund requests.</td></tr>@endforelse</tbody>
        </table></div>
        {{ $refunds->links() }}
    </div>
</div>
@endsection
