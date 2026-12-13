# ReneSejling.dk Support & Opdateringer

Kundeplugin der henter kontrollerede opdateringer fra updates.renesejling.dk i stedet for fra leverandørerne. Offentligt repo: ingen hemmeligheder her. Nøglen ligger i `wp-config.php`.

## wp-config.php

```php
define( 'RSSUPPORT_KEY', '…' );                                 // required: 64 hex characters
define( 'RSSUPPORT_SERVER', 'https://updates.renesejling.dk' ); // optional: staging only
define( 'RSSUPPORT_PUBLIC_KEYS', 'base64key1,base64key2' );     // optional: overrides the built-in public keys (staging)
define( 'RSSUPPORT_UNPROTECTED', true );                        // optional: emergency exit for the protection module
```

## Active or blocked

A site with an active key gets updates from the server. A blocked key gets none. There is no dry-run mode.

## Security

- The manifest signature (ed25519) is verified before use. Wrong site, stale manifest, bad signature: nothing happens and nothing is shown to the customer.
- Package URLs must be HTTPS on the exact server host. sha256 is checked before every installation.
- The `Authorization` header is only sent to the exact server host over HTTPS.

## Development

`composer install`, then `composer lint`, `composer phpstan` and `composer test`. Release builds use `composer install --no-dev --optimize-autoloader`.
Requires PHP 7.4 and WordPress 6.6.
