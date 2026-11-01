@extends('frontend.layouts.app')

@section('content')
    <!-- Hover CSS -->
    <style>
        .pricing-card,
        .pricing-card-popular {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .pricing-card:hover,
        .pricing-card-popular:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15) !important;
            z-index: 10;
        }
        .card {
      transition: all 0.3s ease-in-out;
    }
    .card.hidden {
      display: none !important;
    }
    </style>
    <!-- Shops create start  -->
    <!-- Wrapper -->


    <div class="d-none aiz-main-wrapper d-flex flex-column justify-content-center bg-light py-5">
        <div class="container">
            <div class="row justify-content-center g-4">

                <!-- Store Partner -->
                <div class="col-md-6 col-lg-4">
                    <div class="card pricing-card h-100 shadow-sm border-0 rounded-4 text-center p-4">
                        <h3 class="fw-bold text-primary">Store Partner</h3>
                        <p class="text-muted">Easy and simple way to sell globally</p>
                        <p class="fw-semibold">Per successful sale</p>
                        <a href="{{ route('register.store_partner') }}"
                            class="btn btn-outline-primary w-100 fw-bold rounded-3 mb-3">Apply Now</a>
                        <p class="small text-muted">No credit card required.<br>You’ll only pay when you start selling.</p>
                        <h5 class="fw-bold mt-3">What You Get</h5>
                        <ul class="list-unstyled text-start mt-3">
                            <li><i class="fa fa-check text-success me-2"></i> Sell Instantly in 200 countries</li>
                            <li><i class="fa fa-check text-success me-2"></i> Integrate quickly with 120+ carts</li>
                            <li><i class="fa fa-check text-success me-2"></i> Scale up for international growth</li>
                            <li><i class="fa fa-check text-success me-2"></i> Sell any type of product</li>
                            <li><i class="fa fa-check text-success me-2"></i> Access to recurring billing</li>
                        </ul>
                    </div>
                </div>

                <!-- Verified Seller (Most Popular) -->
                <div class="col-md-6 col-lg-4">
                    <div
                        class="card pricing-card-popular h-100 shadow border-2 border-primary rounded-4 text-center p-4 position-relative">
                        <span
                            class="w-25 badge bg-primary position-absolute top-0 start-50 translate-middle-x px-3 py-2 rounded-pill">
                            Most Popular
                        </span>
                        <h3 class="fw-bold text-primary mt-4">Seller Partner</h3>
                        <p class="text-muted">Develop & Boost your subscription business</p>
                        <p class="fw-semibold">Per successful sale</p>
                        <a href="{{ route('register.seller_partner') }}"
                            class="btn btn-primary w-100 fw-bold rounded-3 mb-3">Apply Now</a>
                        <p class="small text-muted">No credit card required.<br>You’ll only pay when you start selling.</p>
                        <h5 class="fw-bold mt-3">What You Get</h5>
                        <ul class="list-unstyled text-start mt-3">
                            <li><i class="fa fa-check text-success me-2"></i> Includes all Store Partner benefits</li>
                            <li><i class="fa fa-check text-success me-2"></i> Retain more customers & reduce churn</li>
                            <li><i class="fa fa-check text-success me-2"></i> Smart subscription management tools</li>
                            <li><i class="fa fa-check text-success me-2"></i> Manage renewals and upgrades</li>
                            <li><i class="fa fa-check text-success me-2"></i> Cover entire subscription lifecycle</li>
                            <li><i class="fa fa-check text-success me-2"></i> Insights through subscription analytics</li>
                        </ul>
                    </div>
                </div>

                <!-- Brand Partner -->
                <div class="col-md-6 col-lg-4">
                    <div class="card pricing-card h-100 shadow-sm border-0 rounded-4 text-center p-4">
                        <h3 class="fw-bold text-primary">Brand Partner</h3>
                        <p class="text-muted">All-in-one solution to sell DIGITAL GOODS globally</p>
                        <p class="fw-semibold">For fast-growing businesses</p>
                        <a href="{{ route('register.brand_partner') }}"
                            class="btn btn-outline-primary w-100 fw-bold rounded-3 mb-3">Apply Now</a>
                        <p class="small text-muted">No credit card required.<br>You’ll only pay when you start selling.</p>
                        <h5 class="fw-bold mt-3">What You Get</h5>
                        <ul class="list-unstyled text-start mt-3">
                            <li><i class="fa fa-check text-success me-2"></i> Includes all Verified Seller benefits</li>
                            <li><i class="fa fa-check text-success me-2"></i> Global tax & regulatory compliance</li>
                            <li><i class="fa fa-check text-success me-2"></i> Invoice management</li>
                            <li><i class="fa fa-check text-success me-2"></i> Reduce backend internal work</li>
                            <li><i class="fa fa-check text-success me-2"></i> Access to 45+ payment methods</li>
                            <li><i class="fa fa-check text-success me-2"></i> Optimize conversion rates</li>
                            <li><i class="fa fa-check text-success me-2"></i> Help for shopping carts customization</li>
                        </ul>
                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- Shops create end    -->

      <!-- Question Section -->
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-8 text-center">
        <h4 class="mb-4">What are you working as?</h4>
        <div class="d-flex justify-content-center gap-3">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="workType" id="individual" value="individual">
            <label class="form-check-label" for="individual">Individual</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="workType" id="company" value="company">
            <label class="form-check-label" for="company">Company</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="workType" id="brand" value="brand">
            <label class="form-check-label" for="brand">Brand</label>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Partner Cards Section -->
  <div class="d-flex" id="partner-card">
    <div class="container">
      <div class="row justify-content-center g-4">

        <!-- Store Partner -->
        <div class="col-md-6 col-lg-4 partner-card" id="storeCard">
          <div class="card pricing-card h-100 shadow-sm border-0 rounded-4 text-center p-4">
            <h3 class="fw-bold text-primary">Store Partner</h3>
            <p class="text-muted">Easy and simple way to sell globally</p>
            <p class="fw-semibold">Per successful sale</p>
            <a href="{{ route('register.store_partner') }}"
               class="btn btn-outline-primary w-100 fw-bold rounded-3 mb-3">Apply Now</a>
            <p class="small text-muted">No credit card required.<br>You’ll only pay when you start selling.</p>
            <h5 class="fw-bold mt-3">What You Get</h5>
            <ul class="list-unstyled text-start mt-3">
              <li><i class="fa fa-check text-success me-2"></i> Sell Instantly in 200 countries</li>
              <li><i class="fa fa-check text-success me-2"></i> Integrate quickly with 120+ carts</li>
              <li><i class="fa fa-check text-success me-2"></i> Scale up for international growth</li>
              <li><i class="fa fa-check text-success me-2"></i> Sell any type of product</li>
              <li><i class="fa fa-check text-success me-2"></i> Access to recurring billing</li>
            </ul>
          </div>
        </div>

        <!-- Seller Partner -->
        <div class="col-md-6 col-lg-4 partner-card" id="sellerCard">
          <div class="card pricing-card-popular h-100 shadow border-2 border-primary rounded-4 text-center p-4 position-relative">
            <span class="w-25 badge bg-primary position-absolute top-0 start-50 translate-middle-x px-3 py-2 rounded-pill">
              Most Popular
            </span>
            <h3 class="fw-bold text-primary mt-4">Seller Partner</h3>
            <p class="text-muted">Develop & Boost your subscription business</p>
            <p class="fw-semibold">Per successful sale</p>
            <a href="{{ route('register.seller_partner') }}"
               class="btn btn-primary w-100 fw-bold rounded-3 mb-3">Apply Now</a>
            <p class="small text-muted">No credit card required.<br>You’ll only pay when you start selling.</p>
            <h5 class="fw-bold mt-3">What You Get</h5>
            <ul class="list-unstyled text-start mt-3">
              <li><i class="fa fa-check text-success me-2"></i> Includes all Store Partner benefits</li>
              <li><i class="fa fa-check text-success me-2"></i> Retain more customers & reduce churn</li>
              <li><i class="fa fa-check text-success me-2"></i> Smart subscription management tools</li>
              <li><i class="fa fa-check text-success me-2"></i> Manage renewals and upgrades</li>
              <li><i class="fa fa-check text-success me-2"></i> Cover entire subscription lifecycle</li>
              <li><i class="fa fa-check text-success me-2"></i> Insights through subscription analytics</li>
            </ul>
          </div>
        </div>

        <!-- Brand Partner -->
        <div class="col-md-6 col-lg-4 partner-card" id="brandCard">
          <div class="card pricing-card h-100 shadow-sm border-0 rounded-4 text-center p-4">
            <h3 class="fw-bold text-primary">Brand Partner</h3>
            <p class="text-muted">All-in-one solution to sell DIGITAL GOODS globally</p>
            <p class="fw-semibold">For fast-growing businesses</p>
            <a href="{{ route('register.brand_partner') }}"
               class="btn btn-outline-primary w-100 fw-bold rounded-3 mb-3">Apply Now</a>
            <p class="small text-muted">No credit card required.<br>You’ll only pay when you start selling.</p>
            <h5 class="fw-bold mt-3">What You Get</h5>
            <ul class="list-unstyled text-start mt-3">
              <li><i class="fa fa-check text-success me-2"></i> Includes all Verified Seller benefits</li>
              <li><i class="fa fa-check text-success me-2"></i> Global tax & regulatory compliance</li>
              <li><i class="fa fa-check text-success me-2"></i> Invoice management</li>
              <li><i class="fa fa-check text-success me-2"></i> Reduce backend internal work</li>
              <li><i class="fa fa-check text-success me-2"></i> Access to 45+ payment methods</li>
              <li><i class="fa fa-check text-success me-2"></i> Optimize conversion rates</li>
              <li><i class="fa fa-check text-success me-2"></i> Help for shopping carts customization</li>
            </ul>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Bootstrap JS + Custom Script -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const storeCard = document.getElementById("storeCard");
    const sellerCard = document.getElementById("sellerCard");
    const brandCard = document.getElementById("brandCard");

    const hideAllCards = () => {
      storeCard.classList.add("d-none");
      sellerCard.classList.add("d-none");
      brandCard.classList.add("d-none");
    };
    const addCard = () => {
      document.getElementById("partner-card").classList.add(
        "flex-column",
        "justify-content-center",
        "pb-5"
        );
    };
    const removeCard = () => {
      document.getElementById("partner-card").classList.remove(
        
        "flex-column",
        "justify-content-center",
       
        "pb-5"
        );
    };


    document.querySelectorAll('input[name="workType"]').forEach((radio) => {
      radio.addEventListener("change", function () {
        hideAllCards();
        switch (this.value) {
          case "individual":
            storeCard.classList.remove("d-none");
            break;
          case "company":
            sellerCard.classList.remove("d-none");
            break;
          case "brand":
            brandCard.classList.remove("d-none");
            break;
        }
        addCard();
      });
      
      
    });

    // Hide all by default
    hideAllCards();
  </script>



    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4="
        crossorigin="anonymous"></script>
    <script type="text/javascript">

        $(document).ready(function () {
            // function recaptchaVerified(){
            //     $("#reg-form").submit();
            // }
            // function form_submit(){
            //     if ($('#quick_newslatter_recaptcha').valid()) {
            //         grecaptcha.execute();
            //     }
            // }

            // $(document).on('click', '#registration_button', form_submit );


            $(".seller_type_card").click(function () {
                $('[name="seller_type"]').val($(this).data('value'))
            })
            $("#company_type").change(function () {
                var val = $(this).val();

                $("#partnership_ntn").attr('placeholder', 'NTN of ' + val);

            })
            $("#store_partner").click(function () {

                $(this).parent().parent().hide()


                $("#personal_info").show();
                $("#seller_form").show();

            });


            $("#verified_seller").click(function () {

                $(this).parent().parent().hide()
                $("#contact_info").show();
                $("#company_details").show();

                $("#personal_info").show();
                $("#shop_info").show();
                $("#seller_form").show();

                $("#personal_info input").each(function () {
                    $(this).attr("required", "required")
                })
                $("#shop_info input").each(function () {
                    $(this).attr("required", "required")
                })
                $("#contact_info input").each(function () {
                    $(this).attr("required", "required")
                })
                $("#company_details input").each(function () {
                    $(this).attr("required", "required")
                })
                $("#seller_form input").each(function () {
                    $(this).attr("required", "required")
                })


            });

            $("#brand_partner").click(function () {

                $(this).parent().parent().hide()
                // $("#contact_info").show();
                // $("#company_details").show();

                $("#personal_info").show();
                $("#shop_info").show();
                $("#seller_form").show();

                $("#personal_info input").each(function () {
                    $(this).attr("required", "required")
                })


                $("#shop_info input").each(function () {
                    $(this).attr("required", "required")
                })

            });

        });






    </script>



@endsection

@section('script')
    @if(get_setting('google_recaptcha') == 1)
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif

    <script>
        @if(get_setting('google_recaptcha') == 1)
            // making the CAPTCHA  a required field for form submission
            $(document).ready(function () {
                $("#reg-form").on("submit", function (evt) {
                    $("#recaptcha_message").html("");
                    var response = grecaptcha.getResponse();
                    if (response.length == 0) {
                        //reCaptcha not verified
                        $("#recaptcha_message").html("Please verify you are human!");
                        evt.preventDefault();
                        return false;
                    }
                    //captcha verified
                    //do the rest of your validations here
                    $("#reg-form").submit();
                });
            });
        @endif

    </script>

@endsection