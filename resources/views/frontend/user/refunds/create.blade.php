@extends('frontend.layouts.user_panel')
@section('panel_content')
<div class="card rounded-0 shadow-none border">
    <div class="card-header"><h1 class="fs-20 mb-0">Request a refund review</h1></div>
    <div class="card-body">
        <p>Order {{ $line->order->code }} · {{ $line->product->name ?? 'Order item' }}</p>
        <p class="text-secondary">Submitting a request starts a review. Approval, funding and payment are separate steps.</p>
        <form method="POST" action="{{ route('refund_request_send', $line->id) }}">
            @csrf
            <label for="refund-reason-code" class="fw-600">Issue type</label>
            <select id="refund-reason-code" name="reason_code" class="form-control mb-3" required>
                @foreach (['defective' => 'Defective', 'damaged' => 'Damaged', 'wrong_item' => 'Wrong item', 'incomplete' => 'Missing parts', 'not_as_described' => 'Not as described', 'non_delivery' => 'Not delivered', 'warranty' => 'Warranty issue', 'change_of_mind' => 'Change of mind', 'other' => 'Other'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('reason_code') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="refund-quantity" class="fw-600">Quantity</label>
            <input id="refund-quantity" name="quantity" type="number" min="1" max="{{ max(1, (int) $line->quantity) }}" value="{{ old('quantity', max(1, (int) $line->quantity)) }}" class="form-control mb-3" required>
            @error('quantity')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
            <label for="refund-reason" class="fw-600">Reason for your request</label>
            <textarea id="refund-reason" name="reason" class="form-control" rows="5" maxlength="5000" required aria-describedby="refund-reason-help">{{ old('reason') }}</textarea>
            <small id="refund-reason-help" class="d-block mb-3">Describe the issue with this order item.</small>
            @error('reason')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
            <button type="submit" class="btn btn-primary">Submit for review</button>
            <a href="{{ route('customer_refund_request') }}" class="btn btn-light">My requests</a>
        </form>
    </div>
</div>
@endsection
