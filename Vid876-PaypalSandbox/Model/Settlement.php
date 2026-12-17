<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Model;

use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\OrderSender;
use Psr\Log\LoggerInterface;
use Vid876\PaypalSandbox\Gateway\Client;
use Vid876\PaypalSandbox\Gateway\OrderData;

/** Called with an exclusive Magento order lock held by the caller. */
class Settlement
{
    public function __construct(
        private readonly Client $client,
        private readonly OrderRepositoryInterface $orders,
        private readonly OrderSender $sender,
        private readonly LoggerInterface $logger
    ) {
    }

    public function process(Order $order, string $flow): string
    {
        $payment = $order->getPayment();
        if (!$payment || $payment->getMethod() !== Config::CODE) {
            throw new \DomainException('Wrong payment method.');
        }
        if ($payment->getAdditionalInformation('paypal_capture') && (float) $order->getTotalDue() <= 0) {
            return 'paid';
        }
        if ($order->getState() !== Order::STATE_PENDING_PAYMENT || $order->hasInvoices()) {
            throw new \DomainException('Order is no longer awaiting payment.');
        }
        $store = (int) $order->getStoreId();
        $id = (string) $payment->getAdditionalInformation('paypal_order');
        $data = new OrderData(
            (string) $order->getIncrementId(),
            (string) $order->getOrderCurrencyCode(),
            (string) $order->getBaseCurrencyCode(),
            (float) $order->getGrandTotal()
        );
        $remote = $this->client->details($store, $id);
        $status = $data->verifyOrder($remote, $id);

        if ($flow === 'cancel' && in_array($status, ['CREATED', 'PAYER_ACTION_REQUIRED', 'VOIDED'], true)
            && $order->canCancel()) {
            $order->cancel();
            $order->addCommentToStatusHistory(__('Buyer canceled the PayPal Sandbox checkout.'));
            $this->orders->save($order);
            return 'canceled';
        }

        // Never initiate a capture during cancellation or administrative reconciliation.
        if ($flow === 'return' && $status === 'APPROVED') {
            try {
                $this->client->capture($store, $id);
            } catch (\Exception $e) {
                // A timeout can occur after the processor accepted the payment.
                $this->logger->warning('Checking uncertain sandbox capture.', ['order' => $order->getIncrementId()]);
            }
            $remote = $this->client->details($store, $id);
        }
        $capture = $data->captureId($remote, $id);
        $payment->setTransactionId($capture);
        $payment->setIsTransactionClosed(true);
        $payment->setIsTransactionPending(false);
        $payment->setCurrencyCode($order->getOrderCurrencyCode());
        $payment->setAdditionalInformation('paypal_capture', $capture);
        $payment->registerCaptureNotification((float) $order->getBaseGrandTotal());
        $this->orders->save($order);

        if (!$order->getEmailSent()) {
            try {
                $this->sender->send($order);
            } catch (\Exception $e) {
                $this->logger->warning('Paid order email was not sent.', ['order' => $order->getIncrementId()]);
            }
        }
        return 'paid';
    }
}
