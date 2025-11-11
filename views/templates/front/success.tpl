<div class="rivas-stripe-success text-center mt-4">
    <h2>{l s='Payment successful' mod='rivas_official'}</h2>
    <p class="lead">{l s='Thank you! Your Stripe payment has been confirmed.' mod='rivas_official'}</p>

    {if isset($order_reference)}
        <p>
            {l s='Order reference:' mod='rivas_official'}
            <strong>{$order_reference|escape:'htmlall':'UTF-8'}</strong>
        </p>
    {/if}

    {if isset($order_amount)}
        <p>
            {l s='Total paid:' mod='rivas_official'}
            <strong>{$order_amount|escape:'htmlall':'UTF-8'}</strong>
        </p>
    {/if}

    {if isset($order_status) && $order_status}
        <p>
            {l s='Current status:' mod='rivas_official'}
            <strong>{$order_status|escape:'htmlall':'UTF-8'}</strong>
        </p>
    {/if}

    <a href="{$urls.base_url|default:'/'|escape:'htmlall':'UTF-8'}" class="btn btn-outline-primary mt-3">
        {l s='Return to the shop' mod='rivas_official'}
    </a>
</div>
