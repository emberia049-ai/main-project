<footer class="footer text-dark pt-5 pb-3 bh-site-footer bh-site-footer--seller" aria-label="Partner site footer">
    <div class="container">
        <div class="row">
            <!-- About Section -->
            <div class="col-lg-2 col-md-6 mb-4 text-center text-md-start">
                @php

                $header_logo =  get_setting('header_logo');
                $logo_url = uploaded_asset(get_setting('header_logo'));
                $my_account_url =  route('profile');
                if( Auth::user() ) {
                    $my_account_url = Auth::user()->user_type == "staff" ? '/admin/profile/' : route('profile');
                }
                
                
            @endphp


                <a href="{{ url('/') }}" class="bh-site-footer__brand">

                        <span class="fs-28 fw-bold bh-site-footer__partner-title">Bighouz Partners</span>

                </a>
                <ul class="list-unstyled">
                    <li class="fs-17"><strong>Mail:</strong> info@bighouz.com</li>
                    <li class="fs-17"><strong>Phone:</strong> +92 333 3120 595</li>
                    <li class="fs-17"><strong>Address:</strong> M-42-43, Zainab Towers, Link Road Model Town, Lahore 54700</li>
                </ul>
            </div>
            <!-- Information Section -->
            <div class="col-12 col-lg-2 col-md-6 mb-4 text-center text-md-start">
                <h5 class="fs-20 fw-bold">Information</h5>
                <ul class="list-unstyled">
                    <li><a href="{{ route('supportpolicy') }}" class="text-dark fs-17 text-decoration-none">Customer Care</a></li>
                    <li><a href="{{ route('brands.all') }}" class="text-dark fs-17 text-decoration-none">Brands</a></li>
                    <li><a href="{{ $my_account_url }}" class="text-dark fs-17 text-decoration-none">My Account</a></li>
                    <li><a href="{{ url('/my-orders') }}" class="text-dark fs-17 text-decoration-none">Orders & Returns</a></li>
                    <li><a href="{{ route('terms') }}" class="text-dark fs-17 text-decoration-none">Terms</a></li>
                </ul>
            </div>
            <!-- Quick Shop Section -->
            <div class="col-12 col-lg-2 col-md-6 mb-4 text-center text-md-start">
                <h5 class="fs-20 fw-bold fw-bold">Quick Shop</h5>
                <ul class="list-unstyled">
                @php
                    $categories = \App\Models\Category::take(5)->get();
                @endphp
                @if(isset($categories))
                       
                       @foreach ($categories as $category)
                       <li><a href="{{ route('products.category', $category->slug) }}" class="text-dark text-decoration-none d-block mb-2">{{ $category->getTranslation('name') }}</a></li>
                       @endforeach
                       
                   @endif
                </ul>
            </div>
            <!-- Customer Services Section -->
            <div class="col-12 col-lg-2 col-md-6 mb-4 text-center text-md-start">
                <h5 class="fs-20 fw-bold">Customer Services</h5>
                <ul class="list-unstyled">
                    <li><a href="{{ route('accept-poliy-page') }}" class="text-dark fs-17 text-decoration-none">Acceptable Use Policy</a></li>
                    <li><a href="{{ route('cookie_policy') }}" class="text-dark fs-17 text-decoration-none">Cookie Policy</a></li>
                    <li><a href="{{ route('user_license') }}" class="text-dark fs-17 text-decoration-none">User License</a></li>
                    <li><a href="{{ route('disclaimer') }}" class="text-dark fs-17 text-decoration-none">Disclaimer</a></li>
                    <li><a href="{{ route('privacy_policy') }}" class="text-dark fs-17 text-decoration-none">Privacy Policy</a></li>
                </ul>
            </div>
            <div class="col-12 col-lg-2 col-md-6 mb-4 text-center text-md-start">
                <h5 class="fs-20 fw-bold">Partner Zone</h5>
                <ul class="list-unstyled">
                    <li><a href="{{ route('shops.create') }}" class="text-dark fs-17 text-decoration-none">Become a Partner</a></li>
                    <li><a href="{{ url('/seller/login') }}" class="text-dark fs-17 text-decoration-none">Partner Login</a></li>
                </ul>
            </div>
            <!-- Newsletter Section -->
            <div class="col-lg-2 col-md-12 text-center text-md-start">
                <h5 class="fs-20 fw-bold">Newsletter</h5>
                <p class="fs-17">Ask our team to add you to Bighouz marketplace updates.</p>
                <a class="bh-footer-cta bh-footer-cta--dark" href="mailto:info@bighouz.com?subject=Bighouz%20marketplace%20updates">Get updates <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                <div class="d-flex justify-content-center justify-content-md-start">
                    <a href="https://www.facebook.com/bighouz/" target="_blank" rel="noopener noreferrer" class="me-3 text-dark bh-social-link" aria-label="Bighouz on Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                    <a href="https://www.instagram.com/big_houz" target="_blank" rel="noopener noreferrer" class="me-3 text-dark bh-social-link" aria-label="Bighouz on Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                    <a href="https://x.com/Big_houz" target="_blank" rel="noopener noreferrer" class="me-3 text-dark bh-social-link" aria-label="Bighouz on X"><i class="fab fa-twitter" aria-hidden="true"></i></a>
                    <a href="https://www.youtube.com/{!! '@Big_houz' !!}" target="_blank" rel="noopener noreferrer" class="me-3 text-dark bh-social-link" aria-label="Bighouz on YouTube"><i class="fab fa-youtube" aria-hidden="true"></i></a>
                    <a href="https://www.pinterest.com/big_houz/" target="_blank" rel="noopener noreferrer" class="text-dark bh-social-link" aria-label="Bighouz on Pinterest"><i class="fab fa-pinterest" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
    <div class="row mt-5">
    <!-- Images Section -->
    <div class="col-lg-6 order-1 order-md-2 text-center text-md-end">
        <span>
            <img src="{{ static_asset('assets/img/visa.png') }}" width="40px" alt="Visa">
            <img src="{{ static_asset('assets/img/mastercard.png') }}" width="40px" alt="Master">
            <img src="{{ static_asset('assets/img/cards/paypal.png') }}" width="50px" alt="PayPal">
        </span>

    </div>

    <!-- Text Section -->
    <div class="col-lg-6 order-2 order-md-1 text-center text-md-start">
        <p class="mb-0 fs-17">©2026 Bighouz by NSD SOFT. All Rights Reserved.</p>
    </div>
   </div>

    </div>
</footer>
