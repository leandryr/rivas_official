# Rivas Stripe Gateway

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4?logo=php) ![PrestaShop](https://img.shields.io/badge/PrestaShop-9.x-DF0067?logo=prestashop) ![Stripe](https://img.shields.io/badge/Stripe-Checkout-635BFF?logo=stripe)

Stripe Checkout module tailored for PrestaShop 9.x stores maintained by **Rivas Technologies LLC** and crafted by lead developer **Leandry Rivas**. It exposes a single payment option that hands the shopper over to Stripe, confirms the session on return, and stores the transaction id inside the order history.

<p align="center">
  <img src="https://img.shields.io/badge/status-stable-success" alt="Status badge" />
</p>

---

## Features

- Seamless Stripe Checkout flow (creation, redirect, success/cancel handling).
- CSRF protection on the payment form using secure cart-bound tokens.
- Session validation plus secure key matching before creating the PrestaShop order.
- Clean success/cancel templates that guide shoppers back into the funnel.
- Centralized configuration panel for Stripe public/secret keys.
- Ready for translation thanks to PrestaShop’s `{l}` helper strings.

## Requirements

- PHP 8.1+ (matches the baseline for PrestaShop 9).
- PrestaShop 9.x instance with HTTPS enabled.
- Stripe account with live/test API keys.
- Composer (locally, for installing PHP dependencies when developing).

## Installation

1. Copy the folder as `modules/rivas_official` inside your PrestaShop root (or clone directly there).
2. Install PHP dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. In the PrestaShop back office, navigate to **Modules → Module Manager**, search for `Rivas Stripe Gateway`, and install/enable it.
4. Head to the module configuration panel and paste your Stripe **publishable** and **secret** keys.

> Tip: When preparing a ZIP for the PrestaShop Module Catalog, run `composer install --no-dev --optimize-autoloader` beforehand so the `vendor/` directory is bundled.

## Configuration

| Setting | Description |
| --- | --- |
| `RIVAS_STRIPE_PUBLIC` | Publishable key used by Stripe Checkout to display the card form. |
| `RIVAS_STRIPE_SECRET` | Secret key used by the module when creating/retrieving sessions. |

Both keys are stored via `Configuration` and can be rotated safely from the back office.

## Payment Flow At A Glance

1. **Checkout** – `hookPaymentOptions` renders the Stripe call-to-action button and injects a CSRF token.
2. **Payment controller** – `controllers/front/payment.php` validates the cart, creates a Stripe Checkout Session, and redirects the shopper.
3. **Stripe return** – On success, Stripe calls back with `session_id`. The module retrieves the session, double-checks metadata, and validates the order.
4. **Confirmation** – The shopper lands on the standard order confirmation page; `hookDisplayPaymentReturn` renders the success template with reference + amount.
5. **Cancellation** – If the shopper cancels, the cancel controller restores the cart in context and suggests next actions.

## Visual Tour

| Checkout step (FO) | Stripe Checkout |
| --- | --- |
| ![Checkout step](docs/screenshots/checkout-step.png) | ![Stripe Checkout](docs/screenshots/stripe-checkout.png) |

| Module list | Module configuration |
| --- | --- |
| ![Module list](docs/screenshots/module-manager.png) | ![Module configuration](docs/screenshots/module-config.png) |

| Order confirmation |
| --- |
| ![Order confirmation](docs/screenshots/order-confirmation.png) |

## Project Structure

```
rivas_official/
├── controllers/
│   └── front/
│       ├── payment.php   # Creates Stripe Checkout sessions
│       ├── success.php   # Confirms the payment and validates the order
│       └── cancel.php    # Restores the cart when a payment is aborted
├── views/
│   └── templates/
│       └── front/
│           ├── payment.tpl
│           ├── success.tpl
│           └── cancel.tpl
├── rivas_official.php     # Main module class (hooks, config, helpers)
├── composer.json
└── vendor/                # Generated via Composer (Stripe SDK)
```

## Development Tips

- Run `composer install` after cloning to pull the Stripe SDK.
- Use `composer update stripe/stripe-php` to bump the SDK when Stripe ships breaking changes.
- Lint controllers with `php -l controllers/front/*.php` as part of your CI pipeline.
- Keep `vendor/` committed in production-ready ZIPs, but feel free to exclude it from development branches if your deployment pipeline runs Composer.

## Releasing

1. `composer install --no-dev --optimize-autoloader`
2. Remove any development-only files (IDE configs, tests, etc.)
3. Zip the folder contents as `rivas_official.zip`
4. Upload via the PrestaShop Module Manager or attach to your GitHub Release.

## Support & Contributions

For bugs or feature requests, open a GitHub issue and include:

- PrestaShop version
- PHP version
- Exact error message and steps to reproduce

Pull requests are welcomed—please accompany changes with context, screenshots (when UI-related), and describe any testing performed.

---

By **Rivas Technologies LLC**, developed by **Leandry Rivas**.
