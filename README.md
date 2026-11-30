# ReneSejling.dk Support & Opdateringer

Kundeplugin der henter kontrollerede opdateringer fra updates.renesejling.dk. Offentligt repo: ingen hemmeligheder her. Nøglen ligger i `wp-config.php`:

```php
define( 'RSSUPPORT_KEY', '…' );                                 // påkrævet
define( 'RSSUPPORT_SERVER', 'https://updates.renesejling.dk' ); // valgfri, til test
define( 'RSSUPPORT_DRY_RUN', true );                            // valgfri
```

Udvikling: `composer install`, derefter `composer lint`, `composer phpstan`, `composer test`.
Krav: PHP 7.4, WordPress 6.6.
