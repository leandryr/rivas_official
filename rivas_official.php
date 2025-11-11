<?php

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php'; // Stripe SDK

class Rivas_Official extends PaymentModule
{
    private const CONFIG_PUBLIC = 'RIVAS_STRIPE_PUBLIC';
    private const CONFIG_SECRET = 'RIVAS_STRIPE_SECRET';
    private const COOKIE_TOKEN = 'rivas_official_token';

    public function __construct()
    {
        $this->name = 'rivas_official';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'Rivas Technologies LLC';
        $this->bootstrap = true;
        $this->controllers = ['payment', 'success', 'cancel'];

        parent::__construct();

        $this->displayName = 'Rivas Stripe Gateway';
        $this->description = 'Custom Stripe integration developed by Rivas Technologies LLC.';
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('paymentOptions')
            && $this->registerHook('displayPaymentReturn')
            && Configuration::updateValue(self::CONFIG_PUBLIC, '')
            && Configuration::updateValue(self::CONFIG_SECRET, '');
    }

    public function uninstall()
    {
        return parent::uninstall()
            && Configuration::deleteByName(self::CONFIG_PUBLIC)
            && Configuration::deleteByName(self::CONFIG_SECRET);
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('saveRivasOfficial')) {
            Configuration::updateValue(self::CONFIG_PUBLIC, Tools::getValue(self::CONFIG_PUBLIC));
            Configuration::updateValue(self::CONFIG_SECRET, Tools::getValue(self::CONFIG_SECRET));
            $output .= $this->displayConfirmation($this->l('Settings updated successfully.'));
        }

        return $output . $this->renderForm();
    }

    private function renderForm()
    {
        $fields_form = [
            'form' => [
                'legend' => ['title' => $this->l('Stripe Configuration')],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->l('Publishable Key'),
                        'name' => self::CONFIG_PUBLIC,
                        'required' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Secret Key'),
                        'name' => self::CONFIG_SECRET,
                        'required' => true,
                    ],
                ],
                'submit' => ['title' => $this->l('Save')],
            ],
        ];

        $helper = new HelperForm();
        $helper->submit_action = 'saveRivasOfficial';
        $helper->fields_value = [
            self::CONFIG_PUBLIC => Configuration::get(self::CONFIG_PUBLIC),
            self::CONFIG_SECRET => Configuration::get(self::CONFIG_SECRET),
        ];

        return $helper->generateForm([$fields_form]);
    }

    public function hookPaymentOptions($params)
    {
        if (!$this->active || !$this->isConfigured()) {
            return [];
        }

        $cart = $this->context->cart;
        if (!$cart instanceof Cart || !$this->checkCurrency($cart)) {
            return [];
        }

        $this->context->smarty->assign([
            'stripe_public_key' => Configuration::get(self::CONFIG_PUBLIC),
            'stripe_payment_link' => $this->context->link->getModuleLink($this->name, 'payment', [], true),
            'rivas_csrf_token' => $this->getCsrfToken(),
        ]);

        $paymentOption = new PaymentOption();
        $paymentOption->setCallToActionText($this->l('Pay with Stripe'))
            ->setAction($this->context->link->getModuleLink($this->name, 'payment', [], true))
            ->setForm($this->fetch('module:rivas_official/views/templates/front/payment.tpl'));

        return [$paymentOption];
    }

    public function hookDisplayPaymentReturn($params)
    {
        if (empty($params['order']) || $params['order']->module !== $this->name) {
            return '';
        }

        $order = $params['order'];
        $currency = new Currency($order->id_currency);
        $orderAmount = $this->formatPrice((float) $order->total_paid, $currency->iso_code);

        $this->context->smarty->assign([
            'order_reference' => $order->reference,
            'order_amount' => $orderAmount,
            'order_status' => $order->getCurrentStateFull($this->context->language->id)['name'] ?? '',
        ]);

        return $this->fetch('module:rivas_official/views/templates/front/success.tpl');
    }

    public function checkCurrency(Cart $cart)
    {
        $currency_order = new Currency($cart->id_currency);
        $currencies_module = $this->getCurrency($cart->id_currency);

        if (is_array($currencies_module) && count($currencies_module)) {
            foreach ($currencies_module as $currency) {
                if ((int) $currency['id_currency'] === (int) $currency_order->id) {
                    return true;
                }
            }
        }

        return false;
    }

    public function isCsrfTokenValid($token)
    {
        $storedToken = (string) ($this->context->cookie->{self::COOKIE_TOKEN} ?? '');

        return !empty($token) && !empty($storedToken) && hash_equals($storedToken, $token);
    }

    private function isConfigured()
    {
        return (bool) Configuration::get(self::CONFIG_PUBLIC)
            && (bool) Configuration::get(self::CONFIG_SECRET);
    }

    private function getCsrfToken()
    {
        if (empty($this->context->cookie->{self::COOKIE_TOKEN})) {
            $this->context->cookie->{self::COOKIE_TOKEN} = Tools::hash(
                ($this->context->customer->secure_key ?? uniqid('', true)) . time()
            );
        }

        return $this->context->cookie->{self::COOKIE_TOKEN};
    }

    private function formatPrice($amount, $isoCode)
    {
        try {
            $locale = Tools::getContextLocale($this->context);

            return $locale->formatPrice($amount, $isoCode);
        } catch (\Exception $e) {
            PrestaShopLogger::addLog(
                sprintf('[RIVAS_OFFICIAL] Unable to format price: %s', $e->getMessage()),
                2
            );

            return sprintf('%s %.2f', $isoCode, $amount);
        }
    }
}
