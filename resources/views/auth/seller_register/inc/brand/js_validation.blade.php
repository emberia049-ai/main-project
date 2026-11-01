<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Hide all error messages initially
            $('.invalid-feedback').hide();
        // Initialize tab navigation
        const tabs = document.querySelectorAll(".nav-tabs .nav-link");
        const tabPanes = document.querySelectorAll(".tab-pane");
        const nextButtons = document.querySelectorAll(".next-tab");
        const prevButtons = document.querySelectorAll(".prev-tab");
        const form = document.getElementById('reg-form');

        // Show first tab by default
        if (tabPanes.length > 0) {
            tabPanes.forEach((pane, index) => {
                if (index === 0) {
                    pane.classList.add('active');
                    pane.style.display = 'block';
                } else {
                    pane.classList.remove('active');
                    pane.style.display = 'none';
                }
            });
        }

        // Password visibility toggle
        document.querySelectorAll('.password-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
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

        // Next button click handler
        nextButtons.forEach((button) => {
            button.addEventListener('click', function () {
                const currentTab = document.querySelector('.tab-pane.active');
                if (!currentTab) return;

                const currentTabId = currentTab.id;

                // Validate current tab before proceeding
                if (validateTab(currentTabId)) {
                    // Hide current tab
                    currentTab.classList.remove('active');
                    currentTab.style.display = 'none';

                    // Show next tab
                    let nextTabId;
                    if (currentTabId === 'tab1') nextTabId = 'tab2';
                    else if (currentTabId === 'tab2') nextTabId = 'tab3';
                    else if (currentTabId === 'tab3') nextTabId = 'tab4';

                    if (nextTabId) {
                        const nextTab = document.getElementById(nextTabId);
                        if (nextTab) {
                            nextTab.classList.add('active');
                            nextTab.style.display = 'block';

                            // Update tab navigation
                            tabs.forEach(tab => tab.classList.remove('active'));
                            const nextNavLink = document.querySelector(`.nav-link[href="#${nextTabId}"]`);
                            if (nextNavLink) nextNavLink.classList.add('active');

                            // Special handling for category preferences
                            if (nextTabId === 'tab2') {
                                validateCategoryPreferences();
                            }
                        }
                    }
                }
            });
        });

        // Previous button click handler
        prevButtons.forEach((button) => {
            button.addEventListener('click', function () {
                const currentTab = document.querySelector('.tab-pane.active');
                if (!currentTab) return;

                const currentTabId = currentTab.id;

                // Hide current tab
                currentTab.classList.remove('active');
                currentTab.style.display = 'none';

                // Show previous tab
                let prevTabId;
                if (currentTabId === 'tab4') prevTabId = 'tab3';
                else if (currentTabId === 'tab3') prevTabId = 'tab2';
                else if (currentTabId === 'tab2') prevTabId = 'tab1';

                if (prevTabId) {
                    const prevTab = document.getElementById(prevTabId);
                    if (prevTab) {
                        prevTab.classList.add('active');
                        prevTab.style.display = 'block';

                        // Update tab navigation
                        tabs.forEach(tab => tab.classList.remove('active'));
                        const prevNavLink = document.querySelector(`.nav-link[href="#${prevTabId}"]`);
                        if (prevNavLink) prevNavLink.classList.add('active');
                    }
                }
            });
        });

        // Form submission handler
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!validateForm()) {
                event.stopPropagation();
                // Show first tab with error
                showFirstErrorTab();
            } else {
                // If form is valid, submit it
                this.submit();
            }

            form.classList.add('was-validated');
        });

        // Real-time validation for password confirmation
        const password = document.querySelector('input[name="password"]');
        const confirmPassword = document.querySelector('input[name="password_confirmation"]');

        if (password && confirmPassword) {
            confirmPassword.addEventListener('input', function () {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity("Passwords do not match.");
                    confirmPassword.classList.add('is-invalid');
                    confirmPassword.classList.remove('is-valid');
                } else {
                    confirmPassword.setCustomValidity("");
                    confirmPassword.classList.remove('is-invalid');
                    confirmPassword.classList.add('is-valid');
                }
            });
        }

        // Category selection validation
        const categoryCheckboxes = document.querySelectorAll('input[name="category_pref_ids[]"]');
        const categoryFeedback = document.querySelector('#tab2 .invalid-feedback');

        // Add click event to category preference boxes
        document.querySelectorAll('.category_pref_box').forEach(box => {
            box.addEventListener('click', function () {
                const checkbox = this.querySelector('input[type="checkbox"]');
                checkbox.checked = !checkbox.checked;
                validateCategoryPreferences();
            });
        });

        categoryCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function () {
                validateCategoryPreferences();
            });
        });

        // Real-time validation for inputs
        document.querySelectorAll('input, select, textarea').forEach(input => {
            // Skip validation for file inputs and checkboxes
            if (input.type !== 'file' && input.type !== 'checkbox') {
                input.addEventListener('blur', function () {
                    validateField(this);
                });

                // Add real-time validation for required fields
                if (input.hasAttribute('required')) {
                    input.addEventListener('input', function () {
                        if (this.value.trim()) {
                            validateField(this);
                        }
                    });
                }
            }
        });

        // Function to validate a specific field
        function validateField(field) {
            // Skip validation for file inputs
            if (field.type === 'file') return true;

            if (!field.checkValidity()) {
                field.classList.add('is-invalid');
                field.classList.remove('is-valid');

                // Show feedback
                const feedback = field.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.style.display = 'block';
                }
                return false;
            } else {
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');

                // Hide feedback
                const feedback = field.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.style.display = 'none';
                }
                return true;
            }
        }

        // Function to validate a specific tab
        function validateTab(tabId) {
            const tab = document.getElementById(tabId);
            if (!tab) return false;

            let isValid = true;

            const inputs = tab.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                // Skip validation for file inputs
                if (input.type === 'file') return;

                // Validate required fields
                if (input.hasAttribute('required') && !input.value.trim()) {
                    input.classList.add('is-invalid');
                    isValid = false;

                    // Show feedback
                    const feedback = input.nextElementSibling;
                    if (feedback && feedback.classList.contains('invalid-feedback')) {
                        feedback.style.display = 'block';
                    }
                } else {
                    // Validate only if the field has value
                    if (input.value.trim()) {
                        if (!input.checkValidity()) {
                            input.classList.add('is-invalid');
                            isValid = false;

                            // Show feedback
                            const feedback = input.nextElementSibling;
                            if (feedback && feedback.classList.contains('invalid-feedback')) {
                                feedback.style.display = 'block';
                            }
                        } else {
                            input.classList.remove('is-invalid');

                            // Hide feedback
                            const feedback = input.nextElementSibling;
                            if (feedback && feedback.classList.contains('invalid-feedback')) {
                                feedback.style.display = 'none';
                            }
                        }
                    }
                }
            });

            // Special validation for category preferences in tab2
            if (tabId === 'tab2') {
                if (!validateCategoryPreferences()) {
                    isValid = false;
                }
            }

            return isValid;
        }

        // Function to validate category preferences
        function validateCategoryPreferences() {
            const selectedCategories = document.querySelectorAll('input[name="category_pref_ids[]"]:checked');
            const categoryContainer = document.querySelector('#tab2 .row'); // Container for categories

            if (selectedCategories.length === 0) {
                if (categoryContainer) categoryContainer.classList.add('is-invalid');
                if (categoryFeedback) {
                    categoryFeedback.textContent = 'Please select at least one category.';
                    categoryFeedback.style.display = 'block';
                }
                return false;
            } else if (selectedCategories.length > 3) {
                if (categoryContainer) categoryContainer.classList.add('is-invalid');
                if (categoryFeedback) {
                    categoryFeedback.textContent = 'You can select up to 3 categories only.';
                    categoryFeedback.style.display = 'block';
                }
                return false;
            } else {
                if (categoryContainer) categoryContainer.classList.remove('is-invalid');
                if (categoryFeedback) {
                    categoryFeedback.style.display = 'none';
                }
                return true;
            }
        }

        // Function to validate the entire form
        function validateForm() {
            let isValid = true;

            // Validate all tabs
            for (let i = 1; i <= 4; i++) {
                if (!validateTab('tab' + i)) isValid = false;
            }

            // Special validation for reCAPTCHA
            @if(get_setting('google_recaptcha') == 1)
                if (typeof grecaptcha !== 'undefined') {
                    const response = grecaptcha.getResponse();
                    if (response.length === 0) {
                        const recaptchaMessage = document.getElementById('recaptcha_message');
                        if (recaptchaMessage) {
                            recaptchaMessage.style.display = 'block';
                            isValid = false;
                        }
                    } else {
                        const recaptchaMessage = document.getElementById('recaptcha_message');
                        if (recaptchaMessage) recaptchaMessage.style.display = 'none';
                    }
                }
            @endif
        
            return isValid;
        }

        // Function to show the first tab with error
        function showFirstErrorTab() {
            for (let i = 1; i <= 4; i++) {
                const tab = document.getElementById('tab' + i);
                if (!tab) continue;

                const invalidFields = tab.querySelectorAll('.is-invalid');
                if (invalidFields.length > 0) {
                    // Hide all tabs
                    document.querySelectorAll('.tab-pane').forEach(pane => {
                        pane.classList.remove('active');
                        pane.style.display = 'none';
                    });

                    // Show the tab with error
                    tab.classList.add('active');
                    tab.style.display = 'block';

                    // Update tab navigation
                    tabs.forEach(tab => tab.classList.remove('active'));
                    const navLink = document.querySelector(`.nav-link[href="#tab${i}"]`);
                    if (navLink) navLink.classList.add('active');

                    // Scroll to the first error
                    invalidFields[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    break;
                }
            }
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