<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Gateway;

/** A single, full capture in the Magento order's base currency. */
final class OrderData
{
    private const CURRENCIES = ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'NZD', 'SGD', 'HKD', 'CHF', 'MXN'];
    private readonly string $amount;

    public function __construct(
        private readonly string $reference,
        private readonly string $currency,
        string $baseCurrency,
        float $total
    ) {
        if ($reference === '' || !self::supported($currency, $baseCurrency)
            || !is_finite($total) || $total < 0.01 || abs($total - round($total, 2)) > 0.000001) {
            throw new \DomainException('Unsupported order amount or currency.');
        }
        $this->amount = number_format($total, 2, '.', '');
    }

    public static function supported(string $currency, string $base): bool
    {
        return $currency === $base && in_array($currency, self::CURRENCIES, true);
    }

    public function payload(string $returnUrl, string $cancelUrl): array
    {
        return [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $this->reference,
                'custom_id' => $this->reference,
                'amount' => ['currency_code' => $this->currency, 'value' => $this->amount]
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl
            ]]]
        ];
    }

    public static function validId(string $id): bool
    {
        return preg_match('/\A[A-Z0-9]{8,30}\z/', $id) === 1;
    }

    public static function approvalUrl(array $response): string
    {
        $id = (string) ($response['id'] ?? '');
        if (self::validId($id)) {
            foreach ($response['links'] ?? [] as $link) {
                $url = (string) ($link['href'] ?? '');
                if (!in_array($link['rel'] ?? '', ['payer-action', 'approve'], true)
                    || !preg_match('~\Ahttps://(?:www\.)?sandbox\.paypal\.com/checkoutnow\?[^\s#\\\\]+\z~i', $url)) {
                    continue;
                }
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                if (($query['token'] ?? null) === $id) {
                    return $url;
                }
            }
        }
        throw new \DomainException('No matching PayPal Sandbox approval link.');
    }

    public function verifyOrder(array $response, string $expectedId): string
    {
        $units = $response['purchase_units'] ?? [];
        if (!self::validId($expectedId) || ($response['id'] ?? null) !== $expectedId
            || ($response['intent'] ?? null) !== 'CAPTURE'
            || count($units) !== 1 || ($units[0]['reference_id'] ?? null) !== $this->reference
            || ($units[0]['custom_id'] ?? null) !== $this->reference) {
            throw new \DomainException('Unexpected PayPal order.');
        }
        $this->checkMoney($units[0]['amount'] ?? []);
        return (string) ($response['status'] ?? '');
    }

    public function captureId(array $response, string $expectedId): string
    {
        $status = $this->verifyOrder($response, $expectedId);
        $captures = $response['purchase_units'][0]['payments']['captures'] ?? [];
        if ($status !== 'COMPLETED' || count($captures) !== 1
            || ($captures[0]['status'] ?? '') !== 'COMPLETED'
            || !self::validId((string) ($captures[0]['id'] ?? ''))) {
            throw new \DomainException('Full capture has not been confirmed.');
        }
        $this->checkMoney($captures[0]['amount'] ?? []);
        return $captures[0]['id'];
    }

    private function checkMoney(array $money): void
    {
        $value = (string) ($money['value'] ?? '');
        if (($money['currency_code'] ?? null) !== $this->currency
            || !preg_match('/\A(\d{1,15})(?:\.(\d{1,2}))?\z/', $value, $parts)
            || ($parts[1] . '.' . str_pad($parts[2] ?? '', 2, '0')) !== $this->amount) {
            throw new \DomainException('The PayPal amount does not match the order.');
        }
    }
}
