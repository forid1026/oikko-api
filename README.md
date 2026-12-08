# ঐক্য (Oikko) API + Admin panel

Laravel 13 backend for the Oikko website ([oikko-nuxt](https://github.com/forid1026/oikko-nuxt)).

- **Public API:** `/v1/...`. It returns JSON for the Nuxt site and saves the website forms.
- **Admin panel:** `/admin` (Blade). Staff manage every list and text on the site there, and read the forms visitors send.

The admin design and the base code (login, layout, tables, blog, rich-text editor, rate limits, gateway key) come from the Sunrise admin panel.

## Running it locally (Laragon)

```bash
composer install
cp .env.example .env          # set DB_DATABASE=oikko_api, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan key:generate
php artisan storage:link
php artisan migrate --seed    # adds the first admin and all content from the Nuxt site
php artisan serve --port=8010
```

Open `http://127.0.0.1:8010/admin` and sign in with `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env`.
If `ADMIN_PASSWORD` is empty, the seeder prints a random password once.

You can run the seeder again safely. It skips any table that already has rows, so it never overwrites your edits.

## Admin panel

| Menu | What it manages |
| --- | --- |
| Hero slider | Home slides: title, text, button, image, category colour |
| Projects | `content/projects/*.md`: facts, outcomes, team, details (rich text), cover, photo gallery, featured, SEO |
| Categories | education, food, clothing … The `key` is fixed; you can change the label, colour and icon |
| Funds | `app/data/funds.ts` |
| Gallery | Photos per category. Width and height are read from the image automatically |
| Team | Founder / executive / member, photo, face position, zoom |
| Milestones, Partners, Ways to join | `milestones.ts`, `partners.ts`, `join.ts` |
| Pages | Privacy, terms … (`/v1/pages/{slug}`) |
| Blog → Posts / Topics | `content/blog/*.md`, plus scheduling and JSON-LD schema |
| Donation → Donation info | Bank details, confirmation steps, warning and transparency texts, quick amounts |
| Donation → Payment numbers | bKash / Nagad / Rocket: the shown number and the copied number |
| Donation → What a gift does | "কত টাকায় কী হয়" cards |
| Inbox | Donations (verify), contact messages, join requests, newsletter. Each has a status, a private note and CSV export |
| Settings | Site info (address, phone, links, stats, home video), Founder (quotes, letter sections, photo) |

Every list has search, an on/off switch, bulk actions and drag-to-reorder (`sort_order`).
Content that starts with `[` is still a placeholder from the Nuxt site. The dashboard counts it so you can fill it in.

## Public API (`/v1`)

Responses are `{ "data": ... }`. The keys use the same camelCase names as the Nuxt TypeScript types (`categoryLabel`, `statusLabel`, `publishedAt`, `copyValue`, `nameEn` …), so you can replace the files in `app/data` with API calls without much change. Image fields are full URLs.

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/v1/bootstrap` | shared data for every page: site, categories, slides, funds, milestones, partners, joinTypes, founder, donation |
| GET | `/v1/site` | name, contact, links, stats, `video` |
| GET | `/v1/home` | site, slides, featured ongoing projects, funds, milestones, partners, joinTypes, founder, 3 latest posts, quickAmounts |
| GET | `/v1/categories` | |
| GET | `/v1/sliders` | |
| GET | `/v1/projects` | `?category=education&status=ongoing&featured=1&year=2024` |
| GET | `/v1/projects/{slug}` | full project + `prev` / `next` |
| GET | `/v1/funds`, `/v1/funds/{slug}` | |
| GET | `/v1/donation` | mobileBanking, bankTransfer, impactTiers, confirmationSteps, warningText, transparencyText, quickAmounts, funds |
| GET | `/v1/gallery` | `?category=food`, `?limit=6`, or pages: `?per_page=24&page=2` (adds `meta`) |
| GET | `/v1/team` | `all`, `founders`, `executives`, `members` |
| GET | `/v1/founder` | `sections[].paragraphs[]` |
| GET | `/v1/milestones`, `/v1/partners`, `/v1/join-types` | |
| GET | `/v1/blogs` | `?topic=slug&search=text&per_page=9&page=2` (no `per_page` = all) |
| GET | `/v1/blogs/{slug}`, `/v1/blog-topics` | |
| GET | `/v1/pages`, `/v1/pages/{slug}` | |
| POST | `/v1/contact` | `name, contact, subject, message` |
| POST | `/v1/join` | `type (volunteer …), name, contact, area, note?` |
| POST | `/v1/donations` | `fund?, amount (Bangla digits OK), method (bkash/nagad/rocket/bank), trx_id, name?, contact` |
| POST | `/v1/newsletter` | `email` |

Forms reply with `201 {success, message}`. A validation error returns `422 {message, errors}`, with messages in Bangla.
The hidden honeypot field `_gotcha` (which the Nuxt forms already send) must stay empty.
`contact` accepts an email, or a 10–15 digit phone number in Bangla or English digits (same rule as `isContact()` in the frontend).

## Using it from Nuxt

The Nuxt site is fully static (`npm run generate`):

- **GET data** is fetched at build time. Rebuild the site after you change content in the admin.
- **Forms** post from the visitor's browser. Put the website's address in `FRONTEND_URL` (for CORS).

`useFormSubmit.ts` can post to `/v1/contact`, `/v1/join`, `/v1/donations` and `/v1/newsletter` instead of Formspree.

## Production checklist

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` = the API's address
- `FRONTEND_URL` = the website address(es), comma separated
- `FORMS_NOTIFY_EMAIL` + `MAIL_*`: to also get every form by email
- Optional: `API_GATEWAY_KEY` (only your own Nuxt server may call the API), `TURNSTILE_SECRET` (CAPTCHA on forms), `TRUSTED_PROXIES` (behind Cloudflare)
- `php artisan storage:link`, then run `php artisan config:cache route:cache view:cache` after each deploy, or use **Admin → Clear cache**
