# Changelog

## v0.1.1 (2026-12-08)

- Package details for Packagist: authors, support links and keywords.
- A security policy and this changelog.

## v0.1.0 (2026-12-08)

First release.

- Send one message or up to 100 at once, look a message up, read the balance.
- Signed requests (`X-Request-Signature`) for keys that require them.
- Safe retries: every send carries a reference, so it never goes out or is charged twice.
- Delivery reports checked by signature, with a ready-made route and event.
- A Laravel notification channel.
- `SmsGateway::fake()` for tests.
- Laravel 12 and 13, PHP 8.2 to 8.4.
