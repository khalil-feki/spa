# Runtime Validation Report

**Generated**: 2026-12-07T21:11:17+01:00  
**Target**: `C:\Users\death\Desktop\spa`

## Summary

| Step | Status | Exit code | Details |
|---|---|---:|---|
| Startup | PASS | n/a | Docker Compose services running; `http://localhost:8091/en/reserver` returned 200 |
| PHPUnit | PASS | 0 | 18 tests, 77 assertions, 2 MySQL-only tests skipped in the SQLite suite |
| MySQL integration | PASS | 0 | 2 tests, 17 assertions: reservation concurrency and gift-card redemption |
| Browser E2E | PASS | 0 | Booking selections/promotions and one-time gift-card redemption verified in Chromium |

## Environment and verdict

```text
environment:
  docker: AVAILABLE — Docker daemon responded and Compose services are healthy
  node: AVAILABLE — v22.13.1
  playwright: AVAILABLE — npx playwright install --with-deps chromium completed
  infra-tier: PRIMARY(Docker-based) — MySQL 8.4 with isolated spa_test database
  browser-tier: PRIMARY(Playwright) — Chromium installed and browser flows exercised
startup: PASS — existing Docker Compose app; /en/reserver returned HTTP 200
integration: PASS — exit_code: 0; SQLite 18 tests/77 assertions/2 skipped; MySQL 2 tests/17 assertions
e2e: PASS — exit_code: 0; location-scoped treatment/employee selection, promotion quotes and stacking rejection, gift-card redemption and duplicate rejection
overall: PASS — required test suites and runtime flows succeeded
```

## Browser flows

- Selected Menzah 8, Hair, an assigned employee, a date and an available time; proceeded to booking details.
- Verified a 20% promo changed a 75.000 price to 60.000, a 10% offer changed it to 67.500, and applying both was rejected.
- Registered a temporary client, redeemed a 7-point gift card, confirmed the balance persisted, then confirmed a second redemption was rejected without changing the balance.
- Exercised completed-booking loyalty against MySQL: 17 configured points were awarded once; a later completion did not duplicate the award. The test data was rolled back.

Temporary browser-test records and MySQL integration fixtures were removed. The test database schema is synchronized with Doctrine mappings.

## Legacy browser tests

No existing Playwright/Cypress browser suite was present. The project’s existing PHPUnit suite and the MySQL integration suite were retained and extended.
