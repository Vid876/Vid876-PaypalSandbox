<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Gateway;

use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Gateway\CommandInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Initialize implements CommandInterface
{
    public function __construct(
        private readonly Client $client,
        private readonly StoreManagerInterface $stores,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(array $commandSubject)
    {
        $payment = $commandSubject['payment']->getPayment();
        $order = $payment->getOrder();
        $storeId = (int) $order->getStoreId();
        $store = $this->stores->getStore($storeId);
        $nonce = bin2hex(random_bytes(24));
        $url = static fn(string $flow): string => $store->getUrl('vid876paypal/payment/index', [
            '_nosid' => true,
            '_query' => ['flow' => $flow, 'state' => $nonce]
        ]);

        try {
            $data = new OrderData(
                (string) $order->getIncrementId(),
                (string) $order->getOrderCurrencyCode(),
                (string) $order->getBaseCurrencyCode(),
                (float) $order->getGrandTotal()
            );
            $result = $this->client->create($storeId, $data->payload($url('return'), $url('cancel')), $nonce);
            $payment->setAdditionalInformation('approval_url', OrderData::approvalUrl($result));
            $payment->setAdditionalInformation('paypal_order', $result['id']);
            $payment->setAdditionalInformation('state_hash', hash('sha256', $nonce));
        } catch (\Throwable $e) {
            $this->logger->error('Sandbox checkout initialization failed.', [
                'store' => $storeId,
                'error_type' => $e::class
            ]);
            throw new LocalizedException(__('PayPal Sandbox could not start. Please try again or select another method.'));
        }

        $order->setCanSendNewEmailFlag(false);
        $commandSubject['stateObject']->setData([
            'state' => Order::STATE_PENDING_PAYMENT,
            'status' => 'pending_payment',
            'is_notified' => false
        ]);
        return null;
    }
}
