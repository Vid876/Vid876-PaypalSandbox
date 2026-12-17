# Vid876 PayPal Sandbox

Magento 2 payment method for a hosted PayPal Sandbox checkout. This AI-assisted reference implementation uses the PayPal Orders v2 API and supports a single full capture per order. It contains no merchant credentials or live-payment switch.

## Installation

Extract the archive at the Magento root. The module should be at `app/code/Vid876/PaypalSandbox/registration.php`. Run these commands from that root as the Magento filesystem owner.

```sh
php bin/magento module:enable Vid876_PaypalSandbox
php bin/magento setup:upgrade
php bin/magento cache:flush
```

For a compiled production deployment, also run the usual dependency injection compilation and deploy static content for the store locales. This extension is intended for a development store.

## Configure PayPal

1. Create or select a **Sandbox** REST app in the [PayPal Developer Dashboard](https://developer.paypal.com/dashboard/applications/sandbox). Use a sandbox business account as the merchant and a separate sandbox personal account as the buyer.
2. In Magento Admin open **Stores → Configuration → Sales → Payment Methods → Vid876 PayPal Sandbox**. Enter the sandbox client ID and secret for the website. Set **Enabled** to **Yes** and save. Refresh configuration cache if prompted.
3. Keep the secret in Magento Admin. The module uses Magento's encrypted backend for the secret and excludes credentials from configuration export. The checkout uses a server-side OAuth token. The browser receives the approval URL.
4. Use the standard Magento checkout. The module supports USD, EUR, GBP, AUD, CAD, NZD, SGD, HKD, CHF and MXN when the base and checkout currency match. The method is hidden until configured. Magento collects the shipping address and calculates the order total before redirecting.

## Test a sample order

Open a sample product such as Joust Duffle Bag (24-MB01), add it to the cart, enter a shipping address and choose a shipping method. Select **PayPal Sandbox** and click **Continue to PayPal Sandbox**. Approve the test payment with the separate buyer account, returning in the same browser session. Confirm a paid invoice and the PayPal capture ID under **Sales → Orders**. A physical order should move from Pending Payment to Processing.

On a second order, cancel at PayPal before approval. Magento verifies the remote order, cancels the pending order and restores the cart. If the return is interrupted, check the merchant's sandbox activity before attempting to pay again.

## Recovery

The following command looks up the PayPal order for the Magento store ID and order number. It records an already completed capture only. It cannot initiate a charge.

```sh
php bin/magento vid876:paypal:reconcile 1 000000125
```

A callback must match the checkout session, state and expected PayPal order. The server checks the reference, amount, currency and capture status. A per-order lock and a stable capture request ID protect retries. Unverified or pending payments stay unpaid.

## Checks and limits

Run `php app/code/Vid876/PaypalSandbox/Test/order-data.php` for the offline validation checks. The local integration was tested on Magento Open Source 2.4.8-p5 with PHP 8.4 and sample data, using a simulated PayPal transport. Approval with an actual PayPal Sandbox buyer account remains unverified.

This module targets Magento's standard storefront checkout. It does not implement live payments, partial captures, online refunds, recurring payments, webhooks or multi-address checkout.

## API references

- [PayPal REST authentication](https://developer.paypal.com/api/rest/authentication/)
- [Orders v2](https://developer.paypal.com/docs/api/orders/v2/)
- [Idempotent requests](https://developer.paypal.com/api/rest/reference/idempotency/)
- [Adobe Commerce payment gateway](https://developer.adobe.com/commerce/php/development/payments-integrations/payment-gateway/)
