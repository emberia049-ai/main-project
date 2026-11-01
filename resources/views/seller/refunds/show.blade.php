@extends('seller.layouts.app')
@section('panel_content')
<div class="card">
    <div class="card-header"><h1 class="fs-20 mb-0">Refund review #{{ $refund->id }}</h1></div>
    <div class="card-body">
        <h2 class="fs-16">Buyer reason</h2><p>{{ $refund->reason }}</p>
        @if($refund->reject_reason)<h2 class="fs-16">Recorded response</h2><p>{{ $refund->reject_reason }}</p>@endif
        <p>Your response does not close the buyer case, transfer funds or establish final approval.</p>
        @if($refund->seller_approval == 0 && $refund->admin_approval == 0 && $refund->refund_status == 0)
            <form method="POST" action="{{ route('seller.vendor_refund_approval') }}" class="mb-4">
                @csrf<input type="hidden" name="refund_id" value="{{ $refund->id }}">
                <button type="submit" class="btn btn-primary">Support this refund request</button>
            </form>
            <form method="POST" action="{{ route('seller.reject_refund_request') }}">
                @csrf<input type="hidden" name="refund_id" value="{{ $refund->id }}">
                <label for="seller-refund-reason">Why do you disagree with this request?</label>
                <textarea id="seller-refund-reason" name="reject_reason" rows="4" class="form-control mb-2" required maxlength="5000">{{ old('reject_reason') }}</textarea>
                @error('reject_reason')<p role="alert" class="text-danger">{{ $message }}</p>@enderror
                @error('reason')<p role="alert" class="text-danger">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn-light">Record disagreement for review</button>
            </form>
        @else<p>Your response or a final review decision has already been recorded.</p>@endif
        <a href="{{ route('seller.vendor_refund_request') }}" class="btn btn-link mt-3">Back to refund reviews</a>
    </div>
</div>
@endsection
