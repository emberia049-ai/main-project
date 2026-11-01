@extends('frontend.layouts.app')

@section('content')
<div class="container min-vh-100 d-flex justify-content-center align-items-center">
        <div class="col-12 col-md-10 col-lg-8 col-xl-6 p-4 p-lg-5 border rounded shadow-sm bg-white mt-5 mb-5">
        <h3>Enter OTP</h3>
            <p>Check your email for a 6-digit OTP code.</p>
            <form method="POST" action="{{ route('verify.otp.submit') }}">
                @csrf
                <input type="text" name="otp" class="form-control" placeholder="Enter OTP" required>
                @error('otp')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
                <button type="submit" class=" btn-primary mt-3 rounded-pill px-3 py-1">Verify</button>
            </form>
        </div>
</div>

@endsection
