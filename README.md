# Vid876 PayPal Sandbox for Magento 2

This Magento 2 extension sends shoppers to PayPal Sandbox for approval. It checks the order reference, total, currency and capture status before recording a paid invoice. Canceled checkouts restore the shopper’s cart.

**[Installable ZIP](Vid876-PaypalSandbox.zip)** · [Module source](Vid876-PaypalSandbox/) · [Configuration and testing guide](Vid876-PaypalSandbox/README.md)

## Install on a development store

Download the linked `Vid876-PaypalSandbox.zip` file and extract it into the Magento root. If you cloned this repository, you can instead copy the `Vid876-PaypalSandbox` directory to `app/code/Vid876/PaypalSandbox`.

Run these commands from the Magento root.

```sh
php bin/magento module:enable Vid876_PaypalSandbox
php bin/magento setup:upgrade
php bin/magento cache:flush
```

In Magento Admin, open **Stores → Configuration → Sales → Payment Methods → Vid876 PayPal Sandbox**. Enter the sandbox app credentials and enable the method. Use a separate sandbox buyer account to approve a test order.

## Verification

This AI-assisted reference project was tested locally with Magento Open Source 2.4.8-p5, PHP 8.4 and sample data. Simulated PayPal responses covered successful checkout, cancellation, duplicate returns and a connection timeout after capture. A transaction with an actual PayPal Sandbox buyer account remains unverified.

Run the offline order validation tests from the repository root with `php Vid876-PaypalSandbox/Test/order-data.php`.
