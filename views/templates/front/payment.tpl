<form method="post" action="{$stripe_payment_link|escape:'htmlall':'UTF-8'}" class="rivas-stripe-payment-form">
    <input type="hidden" name="rivas_csrf_token" value="{$rivas_csrf_token|escape:'htmlall':'UTF-8'}">
    <button type="submit" class="btn btn-primary w-100">
        {l s='Pay securely with Stripe' mod='rivas_official'}
    </button>
    <p class="text-muted small mt-2 mb-0">
        {l s='You will be redirected to Stripe to complete your payment safely.' mod='rivas_official'}
    </p>
</form>
