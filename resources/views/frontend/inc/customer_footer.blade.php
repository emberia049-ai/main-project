
<footer class="footer bg-black text-white pt-5 pb-3 bh-site-footer" aria-label="Site footer">
    <div class="container">
        <div class="row g-4">
            <!-- About Section -->
            <div class="col-lg-2 col-md-6 text-center text-md-start">
                @php
                    $header_logo = get_setting('header_logo');
                    $logo_url = uploaded_asset(get_setting('header_logo'));
                    $my_account_url = route('profile');
                    if(Auth::user()){
                        $my_account_url = Auth::user()->user_type == "staff" ? '/admin/profile/' : route('profile');
                    }
                @endphp
                <a href="{{ url('/') }}" class="bh-site-footer__brand" aria-label="{{ env('APP_NAME') }} home">
                    @if ($header_logo != null)
                        <img src="{{ $logo_url }}" alt="{{ env('APP_NAME') }}" class="img-fluid mb-4">
                    @else
                        <img src="{{ static_asset('assets/img/logo.png') }}" alt="{{ env('APP_NAME') }}" class="img-fluid mb-4 bh-site-footer__logo">
                    @endif
                </a>

                <!-- Social Links -->
                <div class="d-flex justify-content-center justify-content-md-start gap-3 mb-4">
                    <a href="https://www.facebook.com/bighouz/" target="_blank" rel="noopener noreferrer" class="text-white fs-4 bh-social-link" aria-label="Bighouz on Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                    <a href="https://www.instagram.com/big_houz" target="_blank" rel="noopener noreferrer" class="text-white fs-4 bh-social-link" aria-label="Bighouz on Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                    <a href="https://x.com/Big_houz" target="_blank" rel="noopener noreferrer" class="text-white fs-4 bh-social-link" aria-label="Bighouz on X"><i class="fab fa-twitter" aria-hidden="true"></i></a>
                    <a href="https://www.youtube.com/{!! '@Big_houz' !!}" target="_blank" rel="noopener noreferrer" class="text-white fs-4 bh-social-link" aria-label="Bighouz on YouTube"><i class="fab fa-youtube" aria-hidden="true"></i></a>
                    <a href="https://www.pinterest.com/big_houz/" target="_blank" rel="noopener noreferrer" class="text-white fs-4 bh-social-link" aria-label="Bighouz on Pinterest"><i class="fab fa-pinterest" aria-hidden="true"></i></a>
                </div>

                <!-- Contact Info -->
                <ul class="list-unstyled small">
                    <li class="mb-2"><i class="fa fa-envelope me-2"></i> info@bighouz.com</li>
                    <li class="mb-2"><i class="fa fa-phone me-2"></i> +92 333 3120 595</li>
                    <li class="mb-2"><i class="fa fa-phone me-2"></i> 04235942626-145</li>
                    <li><i class="fa fa-map-marker me-2"></i> M-42-43, Zainab Towers, Link Road Model Town, Lahore 54700</li>
                </ul>
            </div>

            <!-- Information Section -->
            <div class="col-6 col-lg-2 col-md-6">
                <h5 class="fw-bold mb-3">Information</h5>
                <ul class="list-unstyled">
                    <li><a href="{{ route('supportpolicy') }}" class="text-white text-decoration-none d-block mb-2">Customer Care</a></li>
                    <li><a href="{{ route('brands.all') }}" class="text-white text-decoration-none d-block mb-2">Brands</a></li>
                    <li><a href="{{ $my_account_url }}" class="text-white text-decoration-none d-block mb-2">My Account</a></li>
                    <li><a href="{{ url('/my-orders') }}" class="text-white text-decoration-none d-block mb-2">Orders & Returns</a></li>
                    <li><a href="{{ route('terms') }}" class="text-white text-decoration-none d-block">Terms</a></li>
                </ul>
            </div>

            <!-- Quick Shop Section -->
            <div class="col-6 col-lg-2 col-md-6">
                <h5 class="fw-bold mb-3">Quick Shop</h5>
                <ul class="list-unstyled">
                    @php
                        $categories = \App\Models\Category::take(5)->get();
                    @endphp
                    @if(isset($categories))
                       
                        @foreach ($categories as $category)
                        <li><a href="{{ route('products.category', $category->slug) }}" class="text-white text-decoration-none d-block mb-2">{{ $category->getTranslation('name') }}</a></li>
                        @endforeach
                        
                    @endif
                </ul>
            </div>

            <!-- Customer Services Section -->
            <div class="col-6 col-lg-2 col-md-6">
                <h5 class="fw-bold mb-3">Customer Services</h5>
                <ul class="list-unstyled">
                    <li><a href="{{ route('accept-poliy-page') }}" class="text-white text-decoration-none d-block mb-2">Acceptable Use Policy</a></li>
                    <li><a href="{{ route('cookie_policy') }}" class="text-white text-decoration-none d-block mb-2">Cookie Policy</a></li>
                    <li><a href="{{ route('user_license') }}" class="text-white text-decoration-none d-block mb-2">User License</a></li>
                    <li><a href="{{ route('disclaimer') }}" class="text-white text-decoration-none d-block mb-2">Disclaimer</a></li>
                    <li><a href="{{ route('privacy_policy') }}" class="text-white text-decoration-none d-block">Privacy Policy</a></li>
                </ul>
            </div>

            <!-- Seller Zone Section -->
            <div class="col-6 col-lg-2 col-md-6">
                <h5 class="fw-bold mb-3">Business Partner Zone</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="{{ route('shops.create') }}" class="text-white text-decoration-none">Be our Partner</a></li>
                    <li class="mb-2"><a href="{{ url('/seller/login') }}" class="text-white text-decoration-none">Partner Login</a></li>
                    <li><a href="{{ route('shops.create') }}" class="btn btn-primary w-50  btn-sm text-dark fw-bold">Apply Now</a></li>
                </ul>
            </div>

            <!-- Newsletter Section -->
           
            <div class="col-lg-2 col-md-12 text-white">
                <h5 class="fw-bold mb-3">Newsletter</h5>
                <p class="small text-light">Ask our team to add you to Bighouz marketplace updates.</p>
                <a class="bh-footer-cta" href="mailto:info@bighouz.com?subject=Bighouz%20marketplace%20updates">Get updates <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>

            </div>

        </div>

        <!-- Bottom Bar -->
        <div class="row align-items-center mt-5 pt-3 border-top border-light">
            <!-- Text Section -->
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <p class="mb-0 small">©2026 Bighouz by NSD SOFT. All Rights Reserved.</p>
            </div>
            <!-- Images Section -->
            <div class="col-md-6 text-center text-md-end">
                <img src="{{ static_asset('assets/img/visa.png') }}" width="40" alt="Visa" class="me-2">
                <img src="{{ static_asset('assets/img/mastercard.png') }}" width="40" alt="Master" class="me-2">
                <img src="{{ static_asset('assets/img/cards/paypal.png') }}" width="50" alt="PayPal">
            </div>

        </div>
    </div>
</footer>
