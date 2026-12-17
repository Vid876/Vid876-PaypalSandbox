<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Model;

use Magento\Framework\Lock\LockManagerInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;
use Vid876\PaypalSandbox\Gateway\OrderData;

class Checkout
{
    public function __construct(
        private readonly OrderFactory $factory,
        private readonly LockManagerInterface $locks,
        private readonly Settlement $settlement
    ) {
    }

    /** The controller supplies the order number from the checkout session only. */
    public function run(int $storeId, string $number, string $flow, string $state, string $token): string
    {
        if ($number === '' || !in_array($flow, ['start', 'return', 'cancel', 'reconcile'], true)) {
            throw new \DomainException('Invalid checkout context.');
        }
        $lock = 'vid876_' . substr(hash('sha256', $storeId . ':' . $number), 0, 36);
        if (!$this->locks->lock($lock, 5)) {
            throw new \RuntimeException('Payment in progress.');
        }
        try {
            // Reload after acquiring the lock so a repeated return sees the saved capture.
            $order = $this->factory->create()->loadByIncrementIdAndStoreId($number, $storeId);
            $payment = $order->getId() ? $order->getPayment() : null;
            if (!$payment || $payment->getMethod() !== Config::CODE) {
                throw new \DomainException('No matching sandbox order.');
            }
            $id = (string) $payment->getAdditionalInformation('paypal_order');
            if ($flow === 'start') {
                if ($order->getState() !== Order::STATE_PENDING_PAYMENT) {
                    throw new \DomainException('Checkout is no longer pending.');
                }
                return OrderData::approvalUrl([
                    'id' => $id,
                    'links' => [['rel' => 'payer-action', 'href' => $payment->getAdditionalInformation('approval_url')]]
                ]);
            }
            if ($flow !== 'reconcile') {
                $expected = (string) $payment->getAdditionalInformation('state_hash');
                if ($state === '' || !hash_equals($expected, hash('sha256', $state))
                    || ($flow === 'return' && $token === '')
                    || ($token !== '' && !hash_equals($id, $token))) {
                    throw new \DomainException('Invalid sandbox return.');
                }
            }
            return $this->settlement->process($order, $flow);
        } finally {
            $this->locks->unlock($lock);
        }
    }
}
