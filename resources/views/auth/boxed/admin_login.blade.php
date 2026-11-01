@extends('auth.layouts.authentication')

@section('content')

<style>
    .custom-input {
    border-radius: 25px !important; /* Border radius for rounded corners */
    border: 1px solid #ececec !important; /* Border color */
    background-color: #f9f9f9 !important; /* Input background color */
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1) !important; /* Border shadow */
    padding: 14px !important; /* Padding inside the input */
    font-size: 14px !important; /* Font size */
    width: 100% !important; /* Full width */
    transition: all 0.3s ease !important; /* Smooth transition on focus */
    height: 50px !important; 
    outline: none !important; 
}

/* Focused state styling */
.custom-input:focus {
    border-color: #cacaca !important; /* Change border color on focus */
    background-color: #fff !important; /* Change background color on focus */
    box-shadow: 0 0 8px rgba(153, 155, 158, 0.4) !important; /* Change shadow color on focus */
    outline: none !important; /* Remove default outline */
}

/* Styling for invalid inputs */
.custom-input.is-invalid {
    border-color: #e3342f !important; /* Red border for invalid input */
    background-color: #ffe5e5 !important; /* Light red background for invalid input */
}

.Login-btn{
    border-radius: 25px !important;
}

.password-toggle{
    right: 20px !important;
}
</style>
    <!-- aiz-main-wrapper -->

    <div class="aiz-main-wrapper d-flex flex-column min-vh-100 bg-white pt-5 pb-5">
    <section class="flex-grow-1 d-flex align-items-center justify-content-center bg-white">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5 col-xxl-4">
                    <!-- Card -->
                    <div class="p-4 p-lg-5 border rounded shadow-sm bg-white">
                        <!-- Titles -->
                        <div class="text-center mb-4">
                            <h1 class="fs-20 fs-md-24 fw-700 text-primary text-uppercase">{{ translate('Welcome Back!') }}</h1>
                            <h5 class="fs-14 fw-400 text-dark">{{ translate('Login To Admin') }}</h5>
                        </div>

                        <!-- Form -->
                        <form class="form-default" method="POST" action="{{ route('login') }}">
                            @csrf
                            <input type="hidden" name="user_type" value="admin">

                            <!-- Email -->
                            <div class="form-group mb-3">
                                <label for="email" class="fs-16 fw-700 text-soft-dark">{{ translate('Email') }}</label>
                                <input type="email" 
                                       class="form-control  {{ $errors->has('email') ? 'is-invalid' : '' }}" 
                                       name="email" 
                                       id="email" 
                                       value="{{ old('email') }}" 
                                       placeholder="{{ translate('johndoe@example.com') }}" 
                                       autocomplete="off">
                                @if ($errors->has('email'))
                                    <div class="invalid-feedback">
                                        {{ $errors->first('email') }}
                                    </div>
                                @endif
                            </div>

                            <!-- Password -->
                            <div class="form-group mb-3">
                                <label for="password" class="fs-16 fw-700 text-soft-dark">{{ translate('Password') }}</label>
                                <div class="position-relative">
                                    <input type="password" 
                                           class="form-control  {{ $errors->has('password') ? 'is-invalid' : '' }}" 
                                           name="password" 
                                           id="password" 
                                           placeholder="{{ translate('Password') }}">
                                    <i class="password-toggle las la-eye la-2x position-absolute top-50 end-0 translate-middle-y me-3" style="cursor: pointer;"></i>
                                </div>
                            </div>

                            <!-- Options -->
                            <div class="row mb-3">
                                <div class="col-6">
                                    <label class="aiz-checkbox mb-0">
                                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                                        <span class="fs-12 fw-400 text-gray-dark">{{ translate('Remember Me') }}</span>
                                        <span class="aiz-square-check"></span>
                                    </label>
                                </div>
                                <div class="col-6 text-end  text-right">
                                    <a href="{{ route('password.request') }}" class="fs-12 fw-400 text-gray-dark"><u>{{ translate('Forgot password?') }}</u></a>
                                </div>
                            </div>

                            <!-- Submit -->
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-primary btn-block fw-700 fs-16 Login-btn">{{ translate('Login') }}</button>
                            </div>
                        </form>

                        <!-- DEMO MODE -->
                        @if (env("DEMO_MODE") == "On")
                            <div class="mb-4">
                                <table class="table table-bordered mb-0">
                                    <tbody>
                                        <tr>
                                            <td>{{ translate('Seller Account') }}</td>
                                            <td>
                                                <button class="btn btn-info btn-sm" onclick="autoFillSeller()">
                                                    {{ translate('Copy credentials') }}
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <!-- Register -->
                        <p class="fs-12 text-center text-gray mb-0">
                            {{ translate('Don’t have an account?') }}
                            <a href="{{ route('shops.create') }}" class="fw-700 fs-14">{{ translate('Register Now') }}</a>
                        </p>

                        <!-- Back to Home -->
                        <div class="text-center mt-3">
                            <a href="{{ url('/') }}" class="fs-14 fw-700 text-primary d-inline-flex align-items-center">
                                <i class="las la-arrow-left fs-20 me-1"></i> {{ translate('Back to Home Page') }}
                            </a>
                        </div>
                    </div> <!-- End card -->
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('script')
    <script type="text/javascript">
        function autoFillSeller(){
            $('#email').val('seller@example.com');
            $('#password').val('123456');
        }
    </script>
@endsection

