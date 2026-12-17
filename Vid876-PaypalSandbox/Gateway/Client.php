<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Gateway;

use Vid876\PaypalSandbox\Model\Config;

class Client
{
    private const ORDERS = '/v2/checkout/orders';
    private array $tokens = [];

    public function __construct(private readonly Config $config, private readonly Transport $transport)
    {
    }

    public function create(int $store, array $payload, string $nonce): array
    {
        return $this->transport->request(
            self::ORDERS,
            $this->headers($store, 'create:' . $nonce),
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)
        );
    }

    public function details(int $store, string $id): array
    {
        return $this->transport->request($this->orderPath($id), $this->headers($store));
    }

    public function capture(int $store, string $id): void
    {
        $this->transport->request(
            $this->orderPath($id) . '/capture',
            $this->headers($store, 'capture:' . $id),
            '{}'
        );
    }

    private function orderPath(string $id): string
    {
        if (!OrderData::validId($id)) {
            throw new \InvalidArgumentException('Invalid PayPal order identifier.');
        }
        return self::ORDERS . '/' . $id;
    }

    private function headers(int $store, string $requestKey = ''): array
    {
        if (($this->tokens[$store]['until'] ?? 0) <= time()) {
            $result = $this->transport->request(
                '/v1/oauth2/token',
                [
                    'Authorization' => $this->config->basicAuth($store),
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ],
                'grant_type=client_credentials'
            );
            if (empty($result['access_token'])) {
                throw new \RuntimeException('Sandbox authentication failed.');
            }
            $this->tokens[$store] = [
                'value' => $result['access_token'],
                'until' => time() + (int) ($result['expires_in'] ?? 0) - 60
            ];
        }
        $headers = [
            'Authorization' => 'Bearer ' . $this->tokens[$store]['value'],
            'Content-Type' => 'application/json'
        ];
        if ($requestKey !== '') {
            $headers['PayPal-Request-Id'] = substr(hash('sha256', $requestKey), 0, 36);
            $headers['Prefer'] = 'return=representation';
        }
        return $headers;
    }
}
