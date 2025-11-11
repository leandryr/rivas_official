<?php

use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

class Rivas_OfficialPaymentModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_column_left = false;
    public $display_column_right = false;

    public function postProcess()
    {
        if (!$this->module->active) {
            $this->redirectToCheckout();
        }

        if (!$this->module->isCsrfTokenValid(Tools::getValue('rivas_csrf_token'))) {
            $this->errors[] = $this->module->l('Your session expired. Please try again.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
        }

        $cart = $this->context->cart;
        if (!$this->isValidCart($cart)) {
            $this->redirectToCheckout();
        }

        $customer = new Customer($cart->id_customer);
        $currency = new Currency($cart->id_currency);
        $amount = (int) Tools::ps_round($cart->getOrderTotal(true, Cart::BOTH) * 100, 0);

        if ($amount <= 0) {
            $this->errors[] = $this->module->l('The order amount must be greater than zero.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
        }

        try {
            Stripe::setApiKey(Configuration::get('RIVAS_STRIPE_SECRET'));

            $session = Session::create([
                'payment_method_types' => ['card'],
                'mode' => 'payment',
                'customer_email' => Validate::isEmail($customer->email) ? $customer->email : null,
                'client_reference_id' => (string) $cart->id,
                'line_items' => [[
                    'price_data' => [
                        'currency' => strtolower($currency->iso_code),
                        'product_data' => [
                            'name' => sprintf($this->module->l('Order #%d', 'payment'), (int) $cart->id),
                        ],
                        'unit_amount' => $amount,
                    ],
                    'quantity' => 1,
                ]],
                'metadata' => [
                    'cart_id' => (int) $cart->id,
                    'customer_id' => (int) $cart->id_customer,
                    'secure_key' => $cart->secure_key,
                    'module' => $this->module->name,
                ],
                'success_url' => $this->buildReturnUrl('success', $cart, true),
                'cancel_url' => $this->buildReturnUrl('cancel', $cart),
            ]);

            Tools::redirect($session->url);
        } catch (ApiErrorException $exception) {
            PrestaShopLogger::addLog(
                sprintf('[RIVAS_STRIPE] Checkout session failed for cart %d: %s', (int) $cart->id, $exception->getMessage()),
                3,
                $exception->getCode(),
                'Cart',
                (int) $cart->id,
                true
            );

            $this->errors[] = $this->module->l('Unable to contact Stripe. Please try again or use a different payment method.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
        } catch (Exception $exception) {
            PrestaShopLogger::addLog(
                sprintf('[RIVAS_STRIPE] Unexpected error for cart %d: %s', (int) $cart->id, $exception->getMessage()),
                3,
                $exception->getCode(),
                'Cart',
                (int) $cart->id,
                true
            );

            $this->errors[] = $this->module->l('An unexpected error occurred. Please try again.');
            $this->redirectWithNotifications($this->getCheckoutUrl());
        }
    }

    private function isValidCart($cart)
    {
        return $cart instanceof Cart
            && $cart->id
            && $cart->id_customer
            && $cart->id_address_delivery
            && $cart->id_address_invoice
            && $this->module->checkCurrency($cart);
    }

    private function getCheckoutUrl()
    {
        return $this->context->link->getPageLink('order', true, null, ['step' => 1]);
    }

    private function redirectToCheckout()
    {
        Tools::redirect($this->getCheckoutUrl());
    }

    private function buildReturnUrl($controller, Cart $cart, $includeSessionPlaceholder = false)
    {
        $params = [
            'cart_id' => (int) $cart->id,
            'secure_key' => $cart->secure_key,
        ];

        $url = $this->context->link->getModuleLink($this->module->name, $controller, $params, true);

        if ($includeSessionPlaceholder) {
            $separator = strpos($url, '?') === false ? '?' : '&';
            $url .= $separator . 'session_id={CHECKOUT_SESSION_ID}';
        }

        return $url;
    }
}
