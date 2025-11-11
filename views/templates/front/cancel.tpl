{assign var=default_cancel value={l s='The payment was cancelled before completion.' mod='rivas_official'}}

<div class="rivas-stripe-cancel text-center mt-4">
    <h2>{l s='Payment cancelled' mod='rivas_official'}</h2>
    <p>{$cancel_message|default:$default_cancel|escape:'htmlall':'UTF-8'}</p>

    <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-3">
        <a href="{$retry_url|escape:'htmlall':'UTF-8'}" class="btn btn-primary">
            {l s='Return to checkout' mod='rivas_official'}
        </a>
        <a href="{$contact_url|escape:'htmlall':'UTF-8'}" class="btn btn-outline-secondary">
            {l s='Contact us' mod='rivas_official'}
        </a>
    </div>
</div>
