<?php

class Rivas_OfficialCancelModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_column_left = false;
    public $display_column_right = false;

    public function initContent()
    {
        parent::initContent();

        $cartId = (int) Tools::getValue('cart_id');
        $secureKey = Tools::getValue('secure_key');
        $cart = new Cart($cartId);

        if (Validate::isLoadedObject($cart) && $cart->secure_key === $secureKey) {
            $this->context->cart = $cart;
            $this->context->cookie->id_cart = (int) $cart->id;
        }

        $this->context->smarty->assign([
            'cancel_message' => $this->module->l('Your Stripe payment was cancelled. You can review your order and try again.'),
            'retry_url' => $this->context->link->getPageLink('order', true, null, ['step' => 3]),
            'contact_url' => $this->context->link->getPageLink('contact', true),
        ]);

        $this->setTemplate('module:rivas_official/views/templates/front/cancel.tpl');
    }
}
