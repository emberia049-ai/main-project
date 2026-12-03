<!DOCTYPE html>
<html>
<head>
    <title>Razorpay Checkout</title>
    <meta charset="utf-8">
</head>
<body>
    <section class="py-4 mb-4 bg-light">
        <div class="container text-center">
            <h2>Complete Your Payment</h2>
            <p>Order: {{ $orderId ?? 'N/A' }}</p>
            <p>Amount: {{ isset($amount) ? single_price($amount) : 'N/A' }}</p>
            
            <form action="{{ route('api.razorpay.payment') }}" method="POST" id="razorpay-pay-form" style="display: none;">
                @csrf
                <input type="hidden" name="razorpay_order_id" value="{{ $razorpayOrderId }}">
                <input type="hidden" name="order_id" value="{{ $orderId }}">
            </form>
        </div>
    </section>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        var options = {
            key: "test_key_replace_with_your_razorpay_key",
            order_id: "{{ $razorpayOrderId }}",
            callback_url: "{{ route('api.razorpay.payment') }}",
            buttontext: "Pay Now",
            name: "{{ config('app.name', 'Bighouz') }}",
            description: "Order Payment",
            theme: {
                color: "#ff7529"
            },
            prefill: {
                name: "{{ auth()->user()->name ?? '' }}",
                email: "{{ auth()->user()->email ?? '' }}"
            },
            handler: function(response) {
                // The payment is complete, submit the form with payment details
                document.getElementById('razorpay-pay-form').submit();
            },
            persist_policy: false,
            locale: "auto"
        };

        try {
            var rzp = new Razorpay(options);
            rzp.on('payment.failed', function(data) {
                alert('Payment failed: ' + data.error.description);
            });
            rzp.open();
        } catch(e) {
            console.error('Razorpay error:', e);
            alert('Error loading Razorpay checkout. Please try again.');
        }
    </script>
</body>
</html>