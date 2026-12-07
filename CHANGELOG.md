# Changelog

## 2026-11-29 — Initial implementation

- Symfony 7 foundation, Docker Compose, MySQL, Twig and EasyAdmin setup
- Cinematic monochrome homepage for all specification sections
- French, Arabic and English language-prefixed routes with RTL support
- Booking flow, availability engine, server-side locking and overlapping-slot protection
- Client registration/login, loyalty ledger, rewards and gift-card entities
- EasyAdmin CRUD for establishments, services, categories, bookings, realizations, rewards and users
- Development fixtures and default admin account
- PHPUnit availability tests
- Docker, environment and deployment documentation

## 2026-12-07 — Runtime and specification fixes

- Started the Docker stack and verified homepage/booking responses in French, English, and Arabic
- Removed the light-mode toggle to honor the dark-only visual requirement
- Isolated Symfony's Docker cache from the host-mounted project files
- Corrected the closed-day availability test so it verifies that a closed schedule returns no slots
- Added the missing SVG favicon
- Documented remaining production work and warned that fixture loading purges database records
- Added EasyAdmin CRUDs for offers, promo codes, settings, hours/closures, gift cards, loyalty history and audit logs
- Added tamper-resistant admin change logging and admin-managed public social/WhatsApp links
- Added client profile editing, hashed one-hour reset tokens, reset email delivery and login/reset/booking rate limits
- Scoped employee booking choices by assigned establishment and validated location access on booking submissions
- Centralized booking locking/rechecks, sent creation/status-change emails, and added ledger invariants with unit tests
- Added a two-process MySQL integration test proving concurrent requests cannot reserve the same employee slot
- Registered the audit logger as a Doctrine on-flush listener and included changed values in create/update details while excluding passwords
- Added localized sitemap and robots endpoints, basic salon structured data, and safe custom error templates
- Added one-time gift-card redemption for loyalty points, configurable points on completed bookings, and exclusive offer/promo-code booking discounts
- Fixed gift-card row locking for the installed Doctrine DBAL MySQL platform API
