# Fleur de Lys Beauty & Spa

Symfony 7.4 application for the Fleur de Lys Beauty & Spa website.

## Local development

### Docker (recommended)

```powershell
docker compose up -d --build
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec php php bin/console doctrine:fixtures:load --no-interaction
```

Open http://localhost:8091/fr. MySQL is available on host port 3307.

**Warning:** `doctrine:fixtures:load` purges existing database records by default. Run it only against a fresh or disposable development database; do not rerun it on a database containing data you need to keep.

### Windows host

```powershell
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
```

Configure `.env.local` from `.env.example`. Do not commit secrets.

## Development admin

Development fixture credentials: `admin@fleurdelys.local` / `ChangeMe123!`. Use `/admin` for the EasyAdmin interface. Change or remove this account before production.

## Tests

```powershell
php bin/phpunit
```

The default suite uses SQLite. The separate MySQL integration suite exercises concurrent employee-slot locking and one-time gift-card redemption against the isolated `spa_test` database:

```powershell
docker compose exec php php bin/console doctrine:migrations:migrate --env=test --no-interaction
docker compose exec php php vendor/bin/phpunit --configuration phpunit.mysql.xml
```

The test database uses the `_test` suffix configured in Doctrine's test environment. Keep it separate from production data.

## Client input still required

- Authorized real photos and videos
- Definitive prices and durations
- Addresses and opening hours for Menzah 8, Lac 2, La Marsa
- WhatsApp number
- Exact Instagram post URLs
- Official Facebook link
- Final French, Arabic and English texts
- SMTP credentials and production domain/certificate
- The configured email sender (`MAILER_FROM`, defaulting to a local development address)

## Remaining work before production

This is a working development foundation, not yet production-ready. Items still requiring implementation or client input include:

- Client-approved hero video, homepage slides, and authorized photos/videos; the current hero is a static placeholder rather than a video/managed slider.
- Editable translations for database content, not only interface labels.
- Admin-managed settings now drive WhatsApp and social links; configure these in the Settings section after logging into `/admin`.
- Employee location assignments are editable in Users. Demo staff were assigned one fictional location each; set real assignments before opening bookings.
- Password reset uses expiring one-time email links. Configure production SMTP and `MAILER_FROM` before using it with clients.
- Admins can issue gift cards for loyalty points; clients can redeem each card once. Completed bookings earn the configured loyalty points (`loyalty_points_per_completed_booking`, set in Admin > Settings; `0` disables earning), and each booking can use one active offer or promo code without stacking.
- Confirmed prices, durations, location details, WhatsApp number, exact Instagram post links, and official social links.
