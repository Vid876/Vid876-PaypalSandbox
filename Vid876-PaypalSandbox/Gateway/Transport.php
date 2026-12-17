<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Gateway;

use Magento\Framework\HTTP\Client\CurlFactory;

class Transport
{
    private const ORIGIN = 'https://api-m.sandbox.paypal.com';

    public function __construct(private readonly CurlFactory $factory)
    {
    }

    /** A fresh client prevents Basic and Bearer headers from crossing requests. */
    public function request(string $path, array $headers, ?string $body = null): array
    {
        $client = $this->factory->create();
        $client->setTimeout(20);
        $client->setOption(CURLOPT_CONNECTTIMEOUT, 5);
        $client->setOption(CURLOPT_FOLLOWLOCATION, false);
        $client->setOption(CURLOPT_SSL_VERIFYPEER, true);
        $client->setOption(CURLOPT_SSL_VERIFYHOST, 2);
        $client->setHeaders(['Accept' => 'application/json'] + $headers);
        if ($body === null) {
            $client->get(self::ORIGIN . $path);
        } else {
            $client->post(self::ORIGIN . $path, $body);
        }
        if (!in_array((int) $client->getStatus(), [200, 201], true)) {
            throw new \RuntimeException('PayPal HTTP ' . (int) $client->getStatus());
        }
        return json_decode($client->getBody(), true, 64, JSON_THROW_ON_ERROR);
    }
}
