<?php
declare(strict_types=1);

namespace Vid876\PaypalSandbox\Controller\Payment;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Vid876\PaypalSandbox\Model\Checkout;

class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RedirectFactory $redirects,
        private readonly Session $session,
        private readonly StoreManagerInterface $stores,
        private readonly Checkout $checkout,
        private readonly ManagerInterface $messages,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): Redirect
    {
        $redirect = $this->redirects->create();
        $redirect->setHeader('Cache-Control', 'private, no-store', true);
        $redirect->setHeader('Referrer-Policy', 'no-referrer', true);
        $number = (string) $this->session->getLastRealOrderId();
        try {
            $flow = $this->request->getParam('flow', 'start');
            if (!in_array($flow, ['start', 'return', 'cancel'], true)) {
                throw new \DomainException('Unknown checkout action.');
            }
            $result = $this->checkout->run(
                (int) $this->stores->getStore()->getId(),
                $number,
                $flow,
                $this->request->getParam('state', ''),
                $this->request->getParam('token', '')
            );
            if ($flow === 'start') {
                return $redirect->setUrl($result);
            }
            if ($result === 'canceled') {
                $restored = $this->session->restoreQuote();
                $this->messages->addNoticeMessage($restored
                    ? __('Payment canceled. Your items are back in your cart.')
                    : __('Payment canceled. Please review your cart.'));
                return $redirect->setPath('checkout/cart');
            }
            if ($result === 'paid') {
                return $redirect->setPath('checkout/onepage/success');
            }
        } catch (\Throwable $e) {
            $this->logger->warning('Sandbox checkout could not be confirmed.', [
                'order' => $number,
                'error_type' => $e::class
            ]);
        }
        $this->messages->addErrorMessage(
            __('Payment could not be confirmed. Please check your order with the store before paying again.')
        );
        return $redirect->setPath('checkout/cart');
    }
}
