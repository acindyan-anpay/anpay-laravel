# Changelog

All notable changes to this package are listed here. Versions follow [Semantic Versioning](https://semver.org).

## [0.1.0] - 2026-12-30

First public release.

- `php artisan anpay:install`: writes `.env` and tests the key.
- `Anpay` facade: checkout, redirect, retrieve, cancel, available gateways, confirmReturn.
- Signed webhook route with duplicate-event protection, firing `AnpayPaid`, `AnpayFailed`, `AnpayOfflinePending`, `AnpayRefunded` and `WebhookReceived`.
- `Payable` model trait, `<x-anpay-button>` Blade component.
- `Anpay::fake()` for tests.
- Laravel 11 and 12.

[0.1.0]: https://github.com/acindyan-anpay/anpay-laravel/releases/tag/v0.1.0
