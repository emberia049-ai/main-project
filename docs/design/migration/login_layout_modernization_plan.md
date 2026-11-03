# Implementation Plan — Login & Auth Page Layout Modernization

Modernize the storefront authentication screens (`/login`, `/mian-navid/login`, `/seller/login`) to deliver an engineering-grade, responsive layout that seamlessly integrates with the Bighouz AppShell, eliminates viewport clipping/auto-scroll jumps, corrects social login icons, and places validation alerts intuitively.

---

## Goal Description

In the current implementation:
1. **Viewport & Scroll Disconnect:** The auth card is surrounded by excessive vertical padding and sizing, causing the viewport to jump down and clip the Precision top navigation bar and category rail on submission or load.
2. **Misplaced Validation Errors:** When a user enters a valid email with an incorrect password, `LoginController.php` flashes `"The password you entered is incorrect"` attached to the `email` key, displaying a confusing password error directly underneath the email field.
3. **Broken Social & Brand Elements:** The top ampersand symbol (`&`) is an unstyled raw glyph rather than the official Bighouz brand mark. The Google login option renders as a blank, unstyled gray square because of deprecated Line Awesome classes (`lab la-google`) instead of FontAwesome 6 (`fa-brands fa-google`).
4. **Card Proportions & Typography (Hallmark Invariants):** The form inputs and actions lack precision hierarchy: native unstyled checkbox, misplaced "Forgot password" links, and lack of a password-visibility toggle.

This plan details the structural and visual overhaul of `AuthLayout.vue`, `Login.vue`, `AdminLogin.vue`, and `LoginController.php`.

---

## User Review Required

> [!IMPORTANT]
> **Authentication Entry Points & Role Guidance:**
> The main `/login` route now supports universal role authentication (Customer, Contractor, Seller, or Admin). We will introduce a subtle, refined role switcher tab at the top of the login card (e.g., `Customer / Contractor` and `Vendor & Admin Desk`) or keep it unified with a helper hint so any user can log in without friction.

> [!NOTE]
> **Password Reset Reminder:**
> Because the `admin@bighouz.com` account was originally seeded from Google OAuth, its database password hash remains an OAuth token until updated. To test password login directly in your local environment, remember to run the one-line terminal command:
> ```powershell
> php artisan tinker --execute="App\Models\User::where('email', 'admin@bighouz.com')->first()->update(['password' => Hash::make('123456')]);"
> ```

---

## Open Questions

None blocking. We are proposing a unified, clean, elevated card layout that stays neatly within the viewport on 1080p and 1440p displays while preserving full responsiveness for mobile screens.

---

## Proposed Changes

```mermaid
flowchart TD
    subgraph Storefront Shell
        TopBar["Top Utility Bar (Deliver to PK, Support)"]
        Header["Main Header (Bighouz Logo, Search, Cart)"]
        NavRail["Midnight Navy Category Navigation Strip"]
    end

    subgraph Auth Container ["Auth Stage (calc(100vh - 260px))"]
        AuthCard["Precision Auth Card (max-width: 440px)"]
        BrandBadge["Bighouz Precision Mark + Title"]
        AlertBanner["Contextual Error Banner (Invalid credentials / Password error)"]
        FormInputs["Refined Inputs + Password Reveal Toggle"]
        SocialRow["Google Login Button with FontAwesome 6 Brand Icon"]
        FooterLinks["Register & Password Recovery Navigation"]
    end

    subgraph Footer Shell
        StorefrontFooter["Storefront Precision Footer"]
    end

    TopBar --> Header --> NavRail --> AuthContainer --> StorefrontFooter
    AuthContainer --> AuthCard
    AuthCard --> BrandBadge --> AlertBanner --> FormInputs --> SocialRow --> FooterLinks
```

---

### Layout & Component Layer

#### [MODIFY] `resources/js/Layouts/AuthLayout.vue`
- **Container Calibration:** Replace `min-height: 100vh` and excessive padding with a balanced container height: `min-height: calc(100vh - 320px)` and `padding: 2rem 1rem`.
- **Top Brand Badge:** Replace the raw glyph with an integrated brand badge featuring the Bighouz mark and a subtle `"Authorized Industrial Access"` security seal.
- **Elevation & Borders:** Style `.bh-auth__card` with a precision border `1px solid #E2E8F0`, rounded corners `14px`, and soft ambient shadow `0 10px 30px -4px rgba(8, 27, 51, 0.06)`.
- **Smooth Viewport Anchoring:** Ensure the top header remains fully visible in the initial viewport at 1280x800 and 1920x1080 resolutions.

#### [MODIFY] `resources/js/Pages/Auth/Login.vue`
- **Error Banner Positioning:** Introduce a top-level alert banner (`.bh-auth-alert`) that displays with a smooth fade when credentials fail, clearly stating the exact issue rather than cramming errors between inputs.
- **Password Visibility Toggle:** Add an interactive show/hide toggle (`<i class="fa-solid fa-eye"></i>` / `eye-slash`) inside the password input field.
- **FontAwesome 6 Social Icons:** Replace `lab la-google` with `<i class="fa-brands fa-google"></i>` and format the Google login action as a modern high-contrast button: `"Sign in with Google"` with the official brand icon.
- **Refined Checkbox & Links:** Implement a custom styled checkbox for "Remember me" and visually align "Forgot password?" cleanly with the action row.
- **Input Dimensions:** Set uniform input height to `44px` with `8px` border radius and focused outline `0 0 0 3px rgba(8, 27, 51, 0.08)`.

#### [MODIFY] `resources/js/Pages/Auth/AdminLogin.vue`
- Synchronize with the updated card styling, ensuring autofill button and admin credentials badge match the unified Hallmark design language.

---

### Backend Controller Layer

#### [MODIFY] `app/Http/Controllers/Auth/LoginController.php`
- **Accurate Error Mapping:**
  - If email is not found: return `['email' => 'No account found with this email address']`.
  - If email is found but password does not match: return `['password' => 'The password you entered is incorrect']`.
  - Also flash a general error message for form-level banner display: `flash('Invalid email or password. Please try again.')->error()`.

---

## Verification Plan

### Automated Tests
1. Run isolated regression test suite:
   ```bash
   php artisan test --filter=LoginSubmissionTest
   ```
2. Build frontend assets and verify zero compilation errors:
   ```bash
   npm run build
   ```

### Manual Verification
1. Open `http://127.0.0.1:8000/login` in the browser.
2. Confirm the entire storefront shell is visible: top utility bar, main logo, search, and midnight navy category strip above the card.
3. Confirm the card is centered, elegant, and fits cleanly without awkward scroll jumps.
4. Verify the Google button renders the Google icon clearly without empty boxes.
5. Test invalid password: verify the error appears on the password field and as a clean alert banner.
6. Test valid login: verify immediate seamless redirect to the corresponding dashboard.

