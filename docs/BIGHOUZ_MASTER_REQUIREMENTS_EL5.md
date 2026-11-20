# Bighouz — one-page verify list (EL5)

Use this after each milestone. If a row fails, see `BIGHOUZ_REQUIREMENTS_GAP_MATRIX.md`.

## The idea in one sentence

**One company uploads the real product once (pictures + specs); many sellers/stores reuse it with their own price and stock; BigHaus takes commission and holds money until delivery.**

---

## 1. Five roles exist and log in separately

- [ ] Admin can approve products and change commission settings  
- [ ] Brand partner can create a **new** product (canonical form)  
- [ ] Seller partner can **import** someone else’s product and set **commercial** price/stock  
- [ ] Store partner can import again and add **margin**  
- [ ] Customer can buy only where B2C is allowed (store/SKIN link)

---

## 2. Two forms (what vs how much)

- [ ] Form 1 (canonical): name, photos, specs — downstream cannot change these  
- [ ] Form 2 (commercial): price, stock, shipping days, discount — each seller/store edits **their** copy  
- [ ] Import does **not** ask to re-upload the same photos

---

## 3. SKIN / import

- [ ] New product gets a **SKIN** or map code  
- [ ] Seller **Marketplace** lists **approved** products only  
- [ ] **Paste SKIN** or pick product → creates `product_seller_map` row  
- [ ] Imported row shows **parent** link (`parent_map_id`) when paste/import chain used

---

## 4. Admin approval vs commission

- [ ] Admin still **approves quality** (`approved` toggle) before public marketplace  
- [ ] With **Global Commission ON** + category mode: **no** red “Commission Required” blocking approve  
- [ ] With **Global Commission OFF** or product-wise mode: product **needs** manual commission before approve  
- [ ] Category commission can be set on **main, sub, or product category** (nearest wins going up the tree)

---

## 5. Commission math (simple)

- [ ] Category only → only category cut applies  
- [ ] Seller shop rate only → only seller cut applies  
- [ ] **Both** set → **add** them (example 8% + 2% of same sale base, or flat + flat in rupees)  
- [ ] Checkout stores split on `order_details` and wallets credit **after delivered + paid**

**Quick test:** One category 8%, one shop 2%, one product Rs 10,000 → platform fee ≈ Rs 1,000 (before reseller downstream split).

---

## 6. Two customer screens

- [ ] Main product URL **without** store code → inquiry / brand story (not sneaking retail cart for brand-only)  
- [ ] URL **with** store SKIN (`/product/.../XXXXXXXXXX`) or store page → **Add to cart** at store price  
- [ ] Store dashboard can **download QR** for store URL (when Milestone 4 done)

---

## 7. Money path

- [ ] Pay → money not instantly in seller pocket  
- [ ] Mark delivered + paid → seller/source/admin wallets update once (no double credit on refresh)

---

## 8. Google / hack hygiene

- [ ] Search Console & Merchant Center: no thousands of fake Japanese product URLs  
- [ ] `public/index.php`, `.htaccess` clean (no hidden redirects for Googlebot)

---

## 9. Homepage (Inertia `/`)

- [ ] Utility bar lavender, navy nav, marketplace hero (not old industrial carousel first)  
- [ ] Partner links use real `/shops/create?role=` URLs  
- [ ] SKIN section says **SKIN** without ™; **Understand SKIN** page loads

---

## Where to look in code

| Check | File |
|-------|------|
| Commission rules | `app/Services/CommissionResolverService.php` |
| Admin approve gate | `resources/views/backend/product/products/index.blade.php` |
| Global switch | `resources/views/backend/sellers/seller_commission/index.blade.php` |
| Import | `app/Http/Controllers/Seller/SellerMarketController.php` |
| Checkout split | `app/Http/Controllers/OrderController.php` |
| Home UI | `resources/js/Pages/Storefront/Home/Index.vue`, `components/home/*` |