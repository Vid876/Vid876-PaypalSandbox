<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Vid876\PaypalSandbox\Gateway\OrderData;
use Vid876\PaypalSandbox\Model\Config;

class Availability implements ObserverInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $stores
    ) {
    }

    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        if ($event->getMethodInstance()->getCode() !== Config::CODE) {
            return;
        }
        $quote = $event->getQuote();
        $storeId = (int) ($quote ? $quote->getStoreId() : $this->stores->getStore()->getId());
        if (!$this->config->enabled($storeId) || ($quote && !OrderData::supported(
            (string) $quote->getQuoteCurrencyCode(),
            (string) $quote->getBaseCurrencyCode()
        ))) {
            $event->getResult()->setData('is_available', false);
        }
    }
}
