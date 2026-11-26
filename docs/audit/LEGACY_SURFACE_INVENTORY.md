# Legacy Surface Inventory Audit

**Generated:** November 26, 2026  
**Purpose:** Document all legacy surfaces in the Bighouz Laravel project for audit and migration planning.

---

## Summary

| Surface | Route File | Load Condition | Controllers | Tables | Status |
|---------|------------|----------------|-------------|--------|--------|
| 1. Auction | `routes/auction.php` | Always | AuctionProductController, AuctionProductBidController | auction_products, auction_product_bids | Active |
| 2. Wholesale | `routes/wholesale.php` | Always | WholesaleProductController | wholesale_prices | Active |
| 3. Affiliate | `routes/affiliate.php` | Addon-gated | AffiliateController | affiliate_users, affiliate_earnings, affiliate_payments, affiliate_withdraw_requests | Conditional |
| 4. POS | `routes/pos.php` | Always | PosController (Admin), SellerPosController | pos_orders, pos_configurations | Active |
| 5. African PG | `routes/african_pg.php` | Always | AfricanPaymentGatewayController, MpesaController, FlutterwaveController, PayfastController | african_credentials | Active |
| 6. Paytm | `routes/paytm.php` | Always | PaytmController, ToyyibpayController, MyfatoorahController, KhaltiController, PhonepeController | paytm_credentials | Active |
| 7. OTP | `routes/otp.php` | Always | OTPVerificationController, OTPController, SmsController, SmsTemplateController | otp_configurations, sms_templates | Active |
| 8. Club Points | `routes/club_points.php` | Always | ClubPointController | club_points, club_point_details | Active |
| 9. Refund Requests | `routes/refund_request.php` | Always | RefundRequestController, BuyerRefundRequestController, SellerRefundRequestController | refund_requests | Active |
| 10. System Update | `routes/update.php` | Commented | UpdateController | N/A | Parked |

---

## Detailed Documentation

### 1. Auction (`routes/auction.php`)

**Route File:** `routes/auction.php`

**Purpose:**
Auction product marketplace functionality enabling:
- Admin management of auction products (Bidad.com integration)
- Seller auction product creation and management
- User bidding on auction items
- Auction purchase history tracking
- Cart integration for auction products

**Load Condition:** Always loaded via `RouteServiceProvider::mapAuctionRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\AuctionProductController` (API V2 at `app/Http/Controllers/Api/V2/AuctionProductController.php`)
  - `App\Http\Controllers\AuctionProductBidController` (API V2 at `app/Http/Controllers/Api/V2/AuctionProductBidController.php`)
  - `App\Http\Controllers\CartController` (auction cart operations)
  - `App\Http\Controllers\HomeController` (home section loading)
- **Views:**
  - Auction product listing pages
  - Auction product detail pages
  - Cart modal for auction products
  - Purchase history view
- **Database Tables:**
  - `auction_products`
  - `auction_product_bids`

**Risk if Removed:**
- Loss of auction marketplace functionality
- Bidad.com integration would be unavailable
- Seller can no longer create auction products
- Users lose bidding capability
- Historical auction data remains but is inaccessible

**Recommendation:** `keep` - Active feature with ongoing usage. Consider API consolidation with modern marketplace flows.

---

### 2. Wholesale (`routes/wholesale.php`)

**Route File:** `routes/wholesale.php`

**Purpose:**
B2B wholesale product marketplace for bulk purchasing:
- Admin wholesale product listing
- Seller wholesale product management
- Separate pricing for wholesale vs retail customers

**Load Condition:** Always loaded via `RouteServiceProvider::mapWholesaleRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\WholesaleProductController`
  - `App\Http\Controllers\Api\V2\WholesaleProductController`
  - `App\Http\Controllers\Api\V2\Seller\WholesaleProductController`
- **Views:**
  - Wholesale product admin list
  - Wholesale seller product management
- **Database Tables:**
  - `wholesale_prices` (product wholesale pricing)

**Risk if Removed:**
- Loss of B2B wholesale functionality
- Wholesale customers lose access to bulk pricing
- Seller can no longer set wholesale prices
- No immediate replacement mechanism

**Recommendation:** `keep` - Core B2B functionality with active users. Consider consolidation with product pricing model.

---

### 3. Affiliate (`routes/affiliate.php`)

**Route File:** `routes/affiliate.php`

**Purpose:**
Affiliate marketing system enabling:
- Affiliate user registration
- Withdrawal request management
- Payment history tracking
- Admin affiliate user management

**Load Condition:** Addon-gated by `addon_is_activated('affiliate_system')` in `RouteServiceProvider::map()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\AffiliateController` (reference may be outdated; routes expect this class)
- **Views:**
  - Affiliate application form
  - Affiliate dashboard for users
  - Admin affiliate management pages
- **Database Tables:**
  - `affiliate_users`
  - `affiliate_config`
  - `affiliate_earnings`
  - `affiliate_payments`
  - `affiliate_withdraw_requests`
  - `affiliate_logs`
  - `affiliate_option`

**Risk if Removed:**
- Affiliate marketing program cannot function
- Existing affiliates lose dashboard access
- Pending withdrawal requests halted
- Earnings tracking unavailable
- Admin loses affiliate management interface

**Recommendation:** `consolidate` - Addon-gated means it's optional. Review usage before deciding. Could be moved to modular architecture.

---

### 4. Point of Sale - POS (`routes/pos.php`)

**Route File:** `routes/pos.php`

**Purpose:**
Physical outlet Point of Sale system:
- Admin POS dashboard and order management
- Seller POS operations for their outlets
- Cart operations for POS checkout
- Thermal printer invoice generation

**Load Condition:** Always loaded via `RouteServiceProvider::mapPosRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\PosController`
  - `App\Http\Controllers\Seller\PosController`
- **Views:**
  - Admin POS dashboard
  - Seller POS dashboard
  - Order summary and receipt views
- **Database Tables:**
  - Uses existing cart/order tables
  - `pos_configurations` (implied)

**Risk if Removed:**
- Physical retail locations lose POS capability
- Seller can no longer process in-person sales
- Thermal printer integration lost
- Cart operations for physical stores unavailable

**Recommendation:** `keep` - Critical for marketplace sellers with physical outlets. Maintains omnichannel capability.

---

### 5. African Payment Gateway (`routes/african_pg.php`)

**Route File:** `routes/african_pg.php`

**Purpose:**
Regional payment gateway integration for African markets:
- Mpesa (Kenya mobile money) integration
- Flutterwave payment processing
- Payfast payment processing

**Load Condition:** Always loaded via `RouteServiceProvider::mapAfricanPaymentGatewayRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\AfricanPaymentGatewayController`
  - `App\Http\Controllers\Payment\FlutterwaveController`
  - `App\Http\Controllers\Payment\MpesaController`
  - `App\Http\Controllers\Payment\PayfastController`
- **Views:**
  - Payment callback handling views
- **Database Tables:**
  - `african_payment_credentials`
  - Mpesa reconciliation tables

**Risk if Removed:**
- African market payment processing stops
- Mpesa customers cannot complete transactions
- Flutterwave/Payfast integrations unavailable
- Revenue loss for African user base

**Recommendation:** `keep` - Regional payment gateway. Important for specific market coverage. Consider modernization.

---

### 6. Paytm (`routes/paytm.php`)

**Route File:** `routes/paytm.php`

**Purpose:**
Indian payment gateway integration (Paytm):
- Paytm payment processing
- Paytm configuration management
- Callback URL handling

**Load Condition:** Always loaded via `RouteServiceProvider::mapPaytmRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\Api\V2\PaytmController`
- **Views:**
  - Paytm callback handlers
- **Database Tables:**
  - Paytm merchant credentials stored in settings

**Risk if Removed:**
- Indian payment method unavailable
- Paytm users cannot checkout
- Paytm wallet integration broken
- Revenue loss for Indian market segment

**Recommendation:** `keep` - Major Indian payment gateway. Essential for that market. Could consolidate with other payment gateways.

---

### 7. OTP Authentication (`routes/otp.php`)

**Route File:** `routes/otp.php`

**Purpose:**
One-Time Password authentication system:
- Phone number verification
- Password reset via OTP
- SMS template management
- Admin OTP configuration

**Load Condition:** Always loaded via `RouteServiceProvider::mapOtpRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\OTPVerificationController`
  - `App\Http\Controllers\OTPController`
  - `App\Http\Controllers\SmsController`
  - `App\Http\Controllers\SmsTemplateController`
- **Views:**
  - OTP verification pages
  - Password reset forms
  - SMS template management
- **Database Tables:**
  - `otp_configurations`
  - `sms_templates`

**Risk if Removed:**
- Phone-based authentication stops working
- Password reset via phone broken
- Admin cannot manage SMS templates
- User verification flow interrupted

**Recommendation:** `keep` - Core authentication mechanism. Used for password reset and verification. Critical security feature.

---

### 8. Club Points (`routes/club_points.php`)

**Route File:** `routes/club_points.php`

**Purpose:**
Loyalty/rewards program:
- User point earning tracking
- Point to wallet conversion
- Admin point configuration
- Product-specific point assignment

**Load Condition:** Always loaded via `RouteServiceProvider::mapClubPointsRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\Api\V2\ClubpointController`
- **Views:**
  - User points dashboard
  - Conversion interface
  - Admin configuration pages
- **Database Tables:**
  - `club_points`
  - `club_point_details`

**Risk if Removed:**
- Loyalty program ends
- Existing points become inaccessible
- Point-to-wallet conversion stops
- Admin loses point configuration

**Recommendation:** `keep` - Active loyalty feature with user engagement. Consider consolidation with other reward systems.

---

### 9. Refund Requests (`routes/refund_request.php`)

**Route File:** `routes/refund_request.php`

**Purpose:**
Customer refund workflow management:
- Customer refund request creation
- Admin refund review and approval
- Seller refund handling
- Rejection reason tracking

**Load Condition:** Always loaded via `RouteServiceProvider::mapRefundRoutes()`

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\RefundRequestController`
  - `App\Http\Controllers\BuyerRefundRequestController`
  - `App\Http\Controllers\SellerRefundRequestController`
  - `App\Http\Controllers\Api\V2\RefundRequestController`
- **Views:**
  - Customer refund request form
  - Admin refund review interface
  - Seller refund handling pages
- **Database Tables:**
  - `refund_requests`
  - Migration also exists for `customer_refund_requests` (newer implementation)

**Risk if Removed:**
- No refund request mechanism
- Customer service workflow broken
- Order dispute resolution impossible
- Legal/compliance issues

**Recommendation:** `keep` - Critical customer service feature. Modernized implementation exists via `customer_refund_requests`.

---

### 10. System Update (`routes/update.php`)

**Route File:** `routes/update.php`

**Purpose:**
Application update/install system:
- Step-by-step update process
- License verification
- Installation wizard

**Load Condition:** **Commented out** in `RouteServiceProvider::map()` (line 84: `//$this->mapUpdateRoutes();`)

**Controllers/Views/Database Dependencies:**
- **Controllers:**
  - `App\Http\Controllers\UpdateController`
- **Views:**
  - Update step pages
  - Installation wizard views
- **Database Tables:**
  - None (upgrade migrations run separately)

**Risk if Removed:**
- Update mechanism unavailable
- Fresh installations cannot proceed
- Existing installations cannot update
- License verification broken

**Recommendation:** `retire-later` - Currently parked/commented out. If not used, can be safely removed. Verify if any deployments still use this path.

---

## Cross-Reference: RouteServiceProvider Mapping

```php
// In map() method - routes loaded in this order:

$this->mapApiRoutes();              // api.php - core API
$this->mapApiSellerRoutes();        // api_seller.php - seller API
$this->mapAdminRoutes();            // admin.php - admin dashboard
$this->mapSellerRoutes();           // seller.php - seller portal

// Conditional loading:
if (addon_is_activated('affiliate_system')) {
    $this->mapAffiliateRoutes();    // routes/affiliate.php
}

$this->mapRefundRoutes();           // routes/refund_request.php
$this->mapClubPointsRoutes();       // routes/club_points.php
$this->mapOtpRoutes();              // routes/otp.php
$this->mapOfflinePaymentRoutes();   // routes/offline_payment.php
$this->mapAfricanPaymentGatewayRoutes(); // routes/african_pg.php
$this->mapPaytmRoutes();            // routes/paytm.php
$this->mapPosRoutes();              // routes/pos.php
$this->mapSellerPackageRoutes();    // routes/seller_package.php
$this->mapDeliveryBoyRoutes();       // routes/delivery_boy.php
$this->mapAuctionRoutes();          // routes/auction.php
$this->mapWholesaleRoutes();        // routes/wholesale.php
$this->mapWebRoutes();              // routes/web.php - all web routes

// Commented out (parked):
// $this->mapUpdateRoutes();         // routes/update.php - PARKED
// $this->mapInstallRoutes();        // routes/install.php - PARKED
```

---

## Parked/Untouched Code

The following files contain Razorpay integration that is parked (not committed) and must NOT be modified:

- `app/Services/PaymentGateway/RazorpayGateway.php`
- `config/payments.php` (Razorpay sections)
- `AppServiceProvider.php` (Razorpay registration)
- `CustomerGatewayPaymentController.php` (Razorpay payment start)
- `resources/views/frontend/razorpay/checkout.blade.php`

---

## Database Tables Summary

| Table | Related Surface | Notes |
|-------|-----------------|-------|
| auction_products | Auction | Core auction products |
| auction_product_bids | Auction | Bids on auction items |
| wholesale_prices | Wholesale | B2B pricing |
| affiliate_users | Affiliate | Affiliate accounts |
| affiliate_earnings | Affiliate | Commission tracking |
| affiliate_payments | Affiliate | Payout records |
| affiliate_withdraw_requests | Affiliate | Withdrawal requests |
| affiliate_logs | Affiliate | Activity logs |
| affiliate_config | Affiliate | System settings |
| club_points | Club Points | User loyalty points |
| club_point_details | Club Points | Point transaction history |
| refund_requests | Refund Requests | Legacy refund records |
| otp_configurations | OTP | OTP settings |
| sms_templates | OTP | SMS message templates |
| customer_refund_requests | Refund Requests | Modern refund system |

---

## Recommendations Summary

| Surface | Action |
|---------|--------|
| Auction | Keep - Active marketplace feature |
| Wholesale | Keep - Core B2B functionality |
| Affiliate | Consolidate - Addon-gated, review usage |
| POS | Keep - Critical for physical retail integration |
| African PG | Keep - Regional payment gateway necessity |
| Paytm | Keep - Major Indian payment method |
| OTP | Keep - Core authentication system |
| Club Points | Keep - Active loyalty program |
| Refund Requests | Keep - Customer service critical |
| System Update | Retire-later - Currently parked, verify usage |

---

*End of documentation*