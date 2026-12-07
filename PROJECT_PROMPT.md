# PROJECT PROMPT — Fleur de Lys Beauty & Spa (official website)

> You are a senior full-stack engineer (Symfony/PHP). Read this entire file before writing any code. Build the project in the phases below, in order. After each phase: run it, fix errors, summarize what was done, then continue. Do not ask for confirmation between phases unless a decision is blocked. Never invent business data (prices, addresses, hours, media): use clearly marked placeholders/fixtures that the admin can replace.

Reference files in this folder:
- `spa.txt` — full cahier des charges (source of truth for features, in French).
- `Site_spa_monochrome_Fleur_de_Lys.png` — homepage mockup (source of truth for visual design).
If this file and `spa.txt` conflict, `spa.txt` wins for features, the mockup wins for visuals.

---

## 1. Goal

A complete, production-ready, **cinematic luxury dark-theme** website for Fleur de Lys Beauty & Spa (Tunis: Menzah 8, Lac 2, La Marsa). It is NOT a mockup: **booking, loyalty, client area and admin must really work.**

## 2. Stack (mandatory)

- Symfony (latest LTS), PHP 8.2+, MySQL 8 (Doctrine ORM + Migrations)
- Twig, HTML5, CSS3, vanilla JavaScript (no heavy SPA framework; small libs OK, e.g. GSAP/Lenis/Swiper if justified)
- Admin: EasyAdmin (customize it to match the brand and roles)
- Symfony Security (roles), Forms + CSRF, Validator, Mailer, Translation component, Messenger optional
- Docker Compose for local dev (php-fpm, nginx, mysql) + `.env.example`
- Tests: PHPUnit for booking-availability logic and loyalty points at minimum

## 3. Visual identity (from mockup — follow closely)

- **Dark only. No light mode.** Palette (define as CSS variables): near-black `#050505`, anthracite `#121212`, dark grey `#1c1c1c`, silver-grey `#9a9a9a`, silver `#cfcfcf`, white-ish text `#ededed`. Strictly monochrome/black & white photography.
- Typography: elegant high-contrast serif for headings (e.g. Cormorant Garamond / Cinzel), wide letter-spacing uppercase for titles/nav/buttons, italic serif for taglines, clean light sans for body (e.g. Montserrat/Inter light).
- Buttons: thin 1px silver outline, uppercase small text, arrow `→`, subtle fill/shift on hover. Thin silver divider lines under titles.
- Generous spacing, soft vignette/dark gradient overlays on images, slow zoom/parallax, fade/reveal on scroll, smooth page transitions. Respect `prefers-reduced-motion`.
- A large faint fleur-de-lis watermark as a decorative element.
- Every page must feel like the same site.

### Homepage layout (mirror the mockup, top to bottom)
1. **Header** (fixed, transparent → solid on scroll): logo (fleur-de-lis + "FLEUR DE LYS / BEAUTY & SPA") left; nav: ACCUEIL, À PROPOS, NOS SOINS, NOS ESPACES, MARIAGE, CONTACT (active item underlined); **RÉSERVER** outlined button right; language switcher FR/AR/EN; mobile burger menu.
2. **Hero**: full-screen background **video** (muted, loop, playsinline, poster fallback) with dark gradient; big title "FLEUR DE LYS", subtitle "BEAUTY & SPA" spaced, thin line, italic tagline *"L'art de prendre soin de vous"*, RÉSERVER button; left vertical scroll indicator; bottom-right slider counter "01 — 03" with prev/next arrows. After the video intro, a high-quality **image slider** continues the experience.
3. **Notre Univers**: split section — cinematic image left, text right: title, italic line *"L'art de prendre soin de soi."*, short philosophy paragraph, DÉCOUVRIR button, fleur-de-lis watermark. Multiple images with cinematic transitions + scroll animations.
4. **Nos Soins** (required by spec, missing from mockup — design it in the same style): service **cards**, large **hover-effect images**, and **category entries** linking to detail pages. Categories: Coiffure, Soins du visage, Soins du corps, Spa & hammam, Onglerie, Maquillage, Beauté, Prestations mariée. All data from DB.
5. **Nos Réalisations** (major section): centered framed cinematic card showing **one réalisation at a time**, vertical scroll to move between items, vertical progress dots on the right, big photos/videos, elegant transitions, continue scrolling to load more. Video items: still image first → **muted preview on hover** → **click opens the exact Instagram post URL** (never just the profile). "VIEW ON INSTAGRAM ↗" label + play icon on video items.
6. **Instagram** (minimal, no second photo catalog): Instagram logo, `@fleurdelyspa`, short invitation line (e.g. *"Suivez notre univers."*), VOIR PLUS → button to the official account.
7. **Nos Espaces**: cards for **Menzah 8, Lac 2, La Marsa** (large image, pin icon, name, DÉCOUVRIR). Works as slider/cards; each shows name, image, address, opening hours, contact, and a button to booking. Homepage cards link to a detail view/modal.
8. **Mariage**: dedicated **section on the homepage** (NO separate nav page in v1): large image/video, bridal services presentation, réalisations photos, reserve/contact button.
9. **CTA band**: silk background, "VOTRE MOMENT COMMENCE ICI" + RÉSERVER.
10. **Footer**: logo + tagline, links (Nos services, Nos espaces, Mariage, Contact), social icons (Instagram, Facebook, WhatsApp), copyright "© Fleur de Lys Beauty & Spa. Tous droits réservés."
- A floating **WhatsApp button** on all important pages.

## 4. Functional requirements

### 4.1 Online booking (must really work)
Two channels: (a) booking form, (b) WhatsApp button (`https://wa.me/<number>` with prefilled message, number configurable in admin).

Form flow: choose établissement → catégorie → prestation → date → see available slots → pick slot → name, phone (+ email optional, notes) → submit.
- **Availability engine**: slots computed from établissement opening hours, working schedule/exceptions (closed days, holidays), service duration, and existing bookings. Unavailable slots cannot be booked.
- **Prevent double booking**: re-check availability server-side inside a DB transaction with locking / unique constraint at submit time. Add a test that proves two concurrent requests cannot take the same slot.
- Statuses: `pending`, `confirmed`, `cancelled`, `completed`. Email notification on creation/status change (configurable, use Mailer with a dev catcher).
- Booking works **without an account**; logged-in clients get it linked to their account.
- Calendar UI: shows available days/hours per établissement + service + duration.

### 4.2 Loyalty & promotions
- Points accumulation (rules configurable in admin: e.g. points per completed booking/amount), balance, **points history** (ledger table, never just a counter), redeem points for rewards.
- **Gift cards are obtained/exchanged with loyalty points only — NO real-money purchase on the site, no payment integration.**
- Promo codes, special offers, birthday offers, loyalty rewards; each with conditions and validity dates, all configurable in admin.

### 4.3 Client area
Account (register/login/reset password): view bookings & history, loyalty points & history, rewards, use gift cards/benefits, edit personal info.

### 4.4 Admin (EasyAdmin, no code changes needed for content updates)
Manage: photos, videos, hero video, homepage slider, réalisations (with exact Instagram post URL + still image + video), Instagram links, texts/descriptions, banners & homepage sections; categories, services (name, description, price, duration, image, availability); établissements (name, address, contacts, hours, images, WhatsApp); bookings (view, confirm, cancel, modify, calendar, availability management); loyalty (points rules, rewards, gift cards, promo codes, birthday offers, conditions/dates); testimonials; contact info; social networks; multilingual content; users & roles.
Audit log for important admin operations (who/what/when).

### 4.5 Roles & security
- `ROLE_ADMIN` full access; `ROLE_EMPLOYEE` limited (e.g. bookings/calendar for own établissement, no site settings/users); `ROLE_CLIENT` own data only.
- Secure authentication, hashed passwords, CSRF on all forms, server-side validation, rate limiting on login/booking/contact, access control via voters/security config, personal-data protection, security headers, no secrets in repo.

### 4.6 Languages
French (default), Arabic, English. **Arabic requires full RTL** (`dir="rtl"`, mirrored layout, Arabic-friendly font). Translatable content (services, categories, texts, établissements) must be editable per language in admin (e.g. Gedmo/Knp translatable or translation tables). Language-prefixed routes (`/fr`, `/ar`, `/en`), `hreflang` tags.

## 5. Non-functional requirements
- Responsive: desktop, tablet, mobile.
- Fast despite heavy media: responsive images (`srcset`, WebP/AVIF), lazy loading, video compression + poster, preload hero only, no layout shift. Animations must stay smooth on low-end devices (graceful degradation).
- Accessible & readable (contrast, focus states, alt text, keyboard nav, ARIA where needed).
- SEO: meta tags, Open Graph, structured data (`BeautySalon`/`LocalBusiness` per établissement), sitemap.xml, robots.txt, clean URLs.
- Proper error handling (custom 404/500 pages in brand style), form errors in each language.
- Clean, maintainable architecture: clear separation of controllers / services / entities / templates; follow Symfony best practices; PSR-12.

## 6. Data model (starting point — refine as needed)
`User`, `Etablissement`, `OpeningHours`, `Closure`, `ServiceCategory`, `Service`, `Booking` (+status, slot start/end, guest info), `Employee`, `Realisation` (type image/video, media, poster, instagram_url, order, published), `MediaAsset`, `HeroSlide`, `HomeSection`, `Testimonial`, `LoyaltyAccount`, `LoyaltyTransaction` (ledger), `Reward`, `GiftCard`, `PromoCode`, `Offer`, `Setting` (contact, socials, WhatsApp), `AuditLog`. Translations for all customer-facing text.

## 7. Delivery phases (do in order)

1. **Foundation**: Symfony project, Docker, DB, base layout, design tokens (CSS variables), fonts, i18n + RTL infrastructure, header/footer. 
2. **Homepage**: all sections per §3 with placeholder media (grayscale), animations, responsive. Visually compare with the mockup.
3. **Domain & admin**: entities, migrations, fixtures (clearly fake data), EasyAdmin CRUDs, roles/permissions, audit log.
4. **Booking**: availability engine, form, calendar UI, statuses, emails, double-booking protection, tests.
5. **Loyalty & promos & client area**.
6. **Réalisations page/section logic**: vertical cinematic scroll, hover video preview, Instagram deep links, infinite loading.
7. **Multilingual completion** (FR/AR/EN, RTL QA), SEO, performance, accessibility pass.
8. **Production readiness**: env/secrets config, HTTPS/domain notes, media storage, DB backup/restore scripts, error logging (Monolog), `README.md` with install + deployment docs.

## 8. Rules for you (the coding agent)
- Do not leave TODO-only stubs for core features; they must work end to end.
- Placeholder media only; real media must come from Fleur de Lys (authorized). Final business info (prices, addresses, hours, numbers) is validated by the client — keep it editable in admin.
- Keep commits small and meaningful; keep a `CHANGELOG`/progress note at the end of each phase.
- If something in the specs is ambiguous, choose the simplest option consistent with this file, note the assumption in `README.md`, and continue.
- At the end, output: how to run locally, default admin credentials for dev only, and a checklist of what still needs client input (media, texts, prices, addresses, WhatsApp number, Instagram post URLs).
