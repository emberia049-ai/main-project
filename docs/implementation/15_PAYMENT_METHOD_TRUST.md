# Payment-method trust containment

Date: 27 October 2026.

The web order writer no longer marks a combined order paid merely because `payment_method` equals `cash_on_counter`, `debit_card` or `credit_card`. Those strings now describe the selected method only; a separately authenticated/correlated payment or cashier transition must own any future paid-state mutation.

Focused source-bound regression proof: **2 tests, 6 assertions, PASS**. The proof also confirms the removed remote activation path cannot call `auth()->login`.

This is a bounded containment fix. It does not certify existing provider callbacks, amount/account matching, late-success recovery, web wallet atomicity or production payment reconciliation. Those remain in the checkout/payment P0.
