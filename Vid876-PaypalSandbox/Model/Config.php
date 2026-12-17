<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const CODE = 'vid876_paypal';
    private const PREFIX = 'payment/' . self::CODE . '/';

    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    public function enabled(int $storeId): bool
    {
        return $this->config->isSetFlag(self::PREFIX . 'active', ScopeInterface::SCOPE_STORE, $storeId)
            && $this->value('client_id', $storeId) !== ''
            && $this->value('client_secret', $storeId) !== '';
    }

    public function basicAuth(int $storeId): string
    {
        if (!$this->enabled($storeId)) {
            throw new \RuntimeException('Sandbox payments are unavailable.');
        }

        // Magento's encrypted backend processes the secret on config read.
        return 'Basic ' . base64_encode(
            $this->value('client_id', $storeId) . ':' . $this->value('client_secret', $storeId)
        );
    }

    private function value(string $field, int $storeId): string
    {
        return trim((string) $this->config->getValue(self::PREFIX . $field, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
