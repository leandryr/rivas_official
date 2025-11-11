<?php

use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

class Rivas_OfficialSuccessModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_column_left = false;
    public $display_column_right = false;

    public function postProcess()
    {
        $sessionId = Tools::getValue('session_id');
        $cartId = (int) Tools::getValue('cart_id');
        $secureKey = Tools::getValue('secure_key');

        if (!$sessionId || !$cartId || !$secureKey) {
            $this->errors[] = $this->module->l('Missing payment confirmation data.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
            return;
        }

        $cart = new Cart($cartId);
        if (!Validate::isLoadedObject($cart) || $cart->secure_key !== $secureKey) {
            $this->errors[] = $this->module->l('We could not verify your cart details.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
            return;
        }

        try {
            Stripe::setApiKey(Configuration::get('RIVAS_STRIPE_SECRET'));
            $session = Session::retrieve($sessionId, ['expand' => ['payment_intent']]);
        } catch (ApiErrorException $exception) {
            PrestaShopLogger::addLog(
                sprintf('[RIVAS_STRIPE] Unable to read checkout session %s: %s', $sessionId, $exception->getMessage()),
                3,
                $exception->getCode(),
                'Cart',
                (int) $cart->id,
                true
            );

            $this->errors[] = $this->module->l('We could not confirm the payment with Stripe.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
            return;
        } catch (Exception $exception) {
            PrestaShopLogger::addLog(
                sprintf('[RIVAS_STRIPE] General error while confirming session %s: %s', $sessionId, $exception->getMessage()),
                3,
                $exception->getCode(),
                'Cart',
                (int) $cart->id,
                true
            );

            $this->errors[] = $this->module->l('An unexpected error occurred while confirming your payment.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
            return;
        }

        if ($session->payment_status !== 'paid') {
            $this->errors[] = $this->module->l('Your payment is still pending. Please try again once it is completed.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
            return;
        }

        if ((int) ($session->metadata['cart_id'] ?? 0) !== (int) $cart->id
            || ($session->metadata['secure_key'] ?? '') !== $cart->secure_key
        ) {
            $this->errors[] = $this->module->l('The payment details did not match the cart.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
            return;
        }

        $orderId = (int) Order::getIdByCartId($cart->id);
        if (!$orderId) {
            $orderId = $this->createOrderFromSession($cart, $session);
        }

        $this->redirectToConfirmation($cart, $orderId, $secureKey);
    }

    private function createOrderFromSession(Cart $cart, Session $session)
    {
        $paymentIntent = $session->payment_intent;
        $transactionId = is_object($paymentIntent) ? $paymentIntent->id : (string) $paymentIntent;
        $amountPaid = isset($session->amount_total) ? ((float) $session->amount_total / 100) : $cart->getOrderTotal(true, Cart::BOTH);

        $this->module->validateOrder(
            $cart->id,
            (int) Configuration::get('PS_OS_PAYMENT'),
            $amountPaid,
            $this->module->displayName,
            null,
            [
                'transaction_id' => $transactionId,
                'stripe_session_id' => $session->id,
            ],
            (int) $cart->id_currency,
            false,
            $cart->secure_key
        );

        return (int) $this->module->currentOrder;
    }

    private function redirectToConfirmation(Cart $cart, $orderId, $secureKey)
    {
        $url = $this->context->link->getPageLink(
            'order-confirmation',
            true,
            null,
            [
                'id_cart' => (int) $cart->id,
                'id_module' => (int) $this->module->id,
                'id_order' => (int) $orderId,
                'key' => $secureKey,
            ]
        );

        Tools::redirect($url);
    }

    private function getCheckoutUrl()
    {
        return $this->context->link->getPageLink('order', true, null, ['step' => 1]);
    }
}
