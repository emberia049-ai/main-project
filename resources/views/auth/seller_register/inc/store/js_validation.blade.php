   <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Initialize variables
            const form = document.getElementById('reg-form');
            const tabPanes = document.querySelectorAll('.tab-pane');
             const nextButtons = document.querySelectorAll('.next-tab');
            const prevButtons = document.querySelectorAll('.prev-tab');
            const categoryCheckboxes = document.querySelectorAll('input[name="category_pref_ids[]"]');
            const categoryContainer = document.getElementById('category-container');
            const categoryError = document.getElementById('category-error');
            
            // Set up tab navigation
            let currentTab = 0;
          
            // Password visibility toggle
            document.querySelectorAll('.password-toggle').forEach(function(toggle) {
                toggle.addEventListener('click', function() {
                    const input = this.previousElementSibling;
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.classList.remove('la-eye');
                        this.classList.add('la-eye-slash');
                    } else {
                        input.type = 'password';
                        this.classList.remove('la-eye-slash');
                        this.classList.add('la-eye');
                    }
                });
            });
            
            // Next button functionality
            nextButtons.forEach(button => {
                button.addEventListener('click', function() {
                    if (validateTab(currentTab)) {
                        showTab(currentTab + 1);
                    }
                });
            });
            
            // Previous button functionality
            prevButtons.forEach(button => {
                button.addEventListener('click', function() {
                    showTab(currentTab - 1);
                });
            });
            
            // Real-time validation for inputs
            document.querySelectorAll('input, select, textarea').forEach(input => {
                input.addEventListener('input', function() {
                    validateField(this);
                    
                    // Special handling for password confirmation
                    if (input.name === 'password_confirmation') {
                        const password = document.querySelector('input[name="password"]');
                        if (password.value !== input.value) {
                            input.setCustomValidity("Passwords do not match.");
                        } else {
                            input.setCustomValidity("");
                        }
                    }
                });
            });
            
            // Category selection handling
            categoryCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    validateCategoryPreferences();
                    
                    // Limit selection to 3 categories
                    const selected = document.querySelectorAll('input[name="category_pref_ids[]"]:checked');
                    if (selected.length >= 3) {
                        categoryCheckboxes.forEach(cb => {
                            if (!cb.checked) {
                                cb.disabled = true;
                            }
                        });
                    } else {
                        categoryCheckboxes.forEach(cb => {
                            cb.disabled = false;
                        });
                    }
                });
            });
            
            // Form submission
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                
                if (validateForm()) {
                    // Form is valid, submit it
                    // alert('Form submitted successfully!');
                    // In a real application, you would submit the form here
                    form.submit();
                } else {
                    // Show errors on all tabs
                    validateAllTabs();
                }
            });
            
            // Function to show a specific tab
            function showTab(tabIndex) {
                // Hide current tab
                tabPanes[currentTab].classList.remove('active');
                
                // Show new tab
                currentTab = tabIndex;
                tabPanes[currentTab].classList.add('active');
                
                // Update progress bar
              
            }
           
            
            // Function to validate a specific field
            function validateField(field) {
                // Clear previous validation
                field.classList.remove('is-invalid', 'is-valid');
                
                // Validate the field
                if (field.checkValidity()) {
                    field.classList.add('is-valid');
                } else {
                    field.classList.add('is-invalid');
                }
            }
            
            // Function to validate category preferences
            function validateCategoryPreferences() {
                const selected = document.querySelectorAll('input[name="category_pref_ids[]"]:checked');
                
                if (selected.length === 0) {
                    categoryContainer.classList.add('is-invalid');
                    // categoryError.style.display = 'block';
                    return false;
                } else if (selected.length > 3) {
                    categoryContainer.classList.add('is-invalid');
                    categoryError.textContent = 'You can select up to 3 categories only.';
                    // categoryError.style.display = 'block';
                    return false;
                } else {
                    categoryContainer.classList.remove('is-invalid');
                    // categoryError.style.display = 'none';
                    return true;
                }
            }
            
            // Function to validate a specific tab
            function validateTab(tabIndex) {
                const tab = tabPanes[tabIndex];
                let isValid = true;
                
                // Validate all required fields in this tab
                const inputs = tab.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    if (input.hasAttribute('required') && !input.value.trim()) {
                        input.classList.add('is-invalid');
                        isValid = false;
                    }
                });
                
                // Special validation for category preferences in tab 2
                if (tabIndex === 1) {
                    if (!validateCategoryPreferences()) {
                        isValid = false;
                    }
                }
                
                return isValid;
            }
            
            // Function to validate all tabs
            function validateAllTabs() {
                let isValid = true;
                
                for (let i = 0; i < tabPanes.length; i++) {
                    if (!validateTab(i)) {
                        isValid = false;
                        // If this is not the current tab, show it to the user
                        if (i !== currentTab) {
                            showTab(i);
                            break;
                        }
                    }
                }
                
                return isValid;
            }
            
            // Function to validate the entire form
            function validateForm() {
                return validateAllTabs();
            }
        });
    </script>
    
    <script type="text/javascript">
            
        $(document).ready(function(){
            let timer;
            const $input = $('#username-input');
            const $feedback = $('#username-feedback');

            $input.on('keyup', function () {
                clearTimeout(timer);
                const username = $input.val();
                $("#submit_button").hide();
                if (username.length < 3) {
                    $feedback.hide();
                    $input.removeClass('is-valid is-invalid');
                    return;
                }

                timer = setTimeout(function () {
                    $.ajax({
                        url: '{{ route("check.username") }}',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            username: username
                        },
                        success: function (response) {
                            if (response.available) {
                                $input.removeClass('is-invalid').addClass('is-valid');
                                $feedback
                                    .removeClass('text-danger bg-danger-subtle')
                                    .addClass('text-success bg-success-subtle border border-success px-2 py-1 rounded')
                                    .text('✅ Username is available')
                                    .show();
                                $("#submit_button").show();
                            } else {
                                $input.removeClass('is-valid').addClass('is-invalid');
                                $feedback
                                    .removeClass('text-success bg-success-subtle')
                                    .addClass('text-danger bg-danger-subtle border border-danger px-2 py-1 rounded')
                                    .text('❌ Username is already taken')
                                    .show();
                                $("#submit_button").hide();
                            }
                        },
                        error: function () {
                            $input.removeClass('is-valid').addClass('is-invalid');
                            $feedback
                                .removeClass('text-success bg-success-subtle')
                                .addClass('text-danger bg-danger-subtle border border-danger px-2 py-1 rounded')
                                .text('⚠️ Server error. Please try again.')
                                .show();
                            $("#submit_button").hide();
                        }
                    });
                }, 400); // debounce
            });
            let emailTimer;
            const $emailInput = $('#email-input');
            const $emailFeedback = $('#email-feedback');

            $emailInput.on('keyup', function () {
                clearTimeout(emailTimer);
                const email = $emailInput.val().trim();
                $("#submit_button").hide();

                // Basic email format validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    $emailInput.removeClass('is-valid').addClass('is-invalid');
                    $emailFeedback
                        .removeClass('text-success bg-success-subtle')
                        .addClass('text-danger bg-danger-subtle border border-danger px-2 py-1 rounded')
                        .text('❌ Invalid email format')
                        .show();
                    return;
                }

                emailTimer = setTimeout(function () {
                    $.ajax({
                        url: '{{ route("check.email") }}',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            email: email
                        },
                        success: function (response) {
                            if (response.available) {
                                $emailInput.removeClass('is-invalid').addClass('is-valid');
                                $emailFeedback
                                    .removeClass('text-danger bg-danger-subtle')
                                    .addClass('text-success bg-success-subtle border border-success px-2 py-1 rounded')
                                    .text('✅ Email is available')
                                    .show();
                                $("#submit_button").show();
                            } else {
                                $emailInput.removeClass('is-valid').addClass('is-invalid');
                                $emailFeedback
                                    .removeClass('text-success bg-success-subtle')
                                    .addClass('text-danger bg-danger-subtle border border-danger px-2 py-1 rounded')
                                    .text('❌ Email is already registered')
                                    .show();
                                $("#submit_button").hide();
                            }
                        },
                        error: function () {
                            $emailInput.removeClass('is-valid').addClass('is-invalid');
                            $emailFeedback
                                .removeClass('text-success bg-success-subtle')
                                .addClass('text-danger bg-danger-subtle border border-danger px-2 py-1 rounded')
                                .text('⚠️ Server error. Please try again.')
                                .show();
                            $("#submit_button").hide();
                        }
                    });
                }, 400);
            });

            $('input[name="category_pref_ids[]"]').on('change', function () {
                let selected = $('input[name="category_pref_ids[]"]:checked');

                if (selected.length >= 3) {
                    $('input[name="category_pref_ids[]"]').not(':checked').prop('disabled', true);
                } else {
                    $('input[name="category_pref_ids[]"]').prop('disabled', false);
                }
            });
            // function recaptchaVerified(){
            //     $("#reg-form").submit();
            // }
            // function form_submit(){
            //     if ($('#quick_newslatter_recaptcha').valid()) {
            //         grecaptcha.execute();
            //     }
            // }

            // $(document).on('click', '#registration_button', form_submit );


            $(".seller_type_card").click(function(){
                $('[name="seller_type"]').val($(this).data('value'))
            })
            $("#company_type").change(function(){
                var val = $(this).val();

                $("#partnership_ntn").attr('placeholder', 'NTN of '+val);

            })
            $("#store_partner").click(function(){

                $(this).parent().parent().hide()


                $("#personal_info").show();
                $("#seller_form").show();   

            });


            $("#verified_seller").click(function(){

                $(this).parent().parent().hide()
                $("#contact_info").show();
                $("#company_details").show();

                $("#personal_info").show();
                $("#shop_info").show();
                $("#seller_form").show();

                $("#personal_info input").each(function(){
                    $(this).attr("required", "required")
                })
                $("#shop_info input").each(function(){
                    $(this).attr("required", "required")
                })
                $("#contact_info input").each(function(){
                    $(this).attr("required", "required")
                })
                $("#company_details input").each(function(){
                    $(this).attr("required", "required")
                })
                $("#seller_form input").each(function(){
                    $(this).attr("required", "required")
                })


            });
            
            $("#brand_partner").click(function(){

                $(this).parent().parent().hide()
                // $("#contact_info").show();
                // $("#company_details").show();

                $("#personal_info").show();
                $("#shop_info").show();
                $("#seller_form").show();

                $("#personal_info input").each(function(){
                    $(this).attr("required", "required")
                })

        
                $("#shop_info input").each(function(){
                    $(this).attr("required", "required")
                })

            });

        });

    




    </script>

    @if(get_setting('google_recaptcha') == 1)
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif

    <script>
     @if(get_setting('google_recaptcha') == 1)
        // making the CAPTCHA  a required field for form submission
        $(document).ready(function(){
            $("#reg-form").on("submit", function(evt)
            {
                $("#recaptcha_message").html("");
                var response = grecaptcha.getResponse();
                if(response.length == 0)
                {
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