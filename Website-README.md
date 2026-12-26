# Dregozone: portfolio and blog

The personal site of Anders Learmonth: a portfolio, blog, `/now` page and small tools, with a single-admin back office.

## Stack

- **Laravel 13** on PHP 8.4+
- **Livewire 4** (class components, plus a single-file page for each running tool), Alpine.js
- **Flux and Flux Pro** UI components, Tailwind CSS 4, built with Vite
- **Auth:** the Laravel Livewire starter kit's own Livewire auth pages (`app/Livewire/Auth`): login, register, password reset, email verification. No Breeze, Jetstream or Fortify.
- **Database:** SQLite locally and in tests; MySQL in production
- **Mail:** Resend
- **Tests:** Pest 5

## What's on the site

### Public

| Path | What it is |
|---|---|
| `/` | Home: hero, featured projects, recent posts, and a replay of a real, redacted Claude Code session |
| `/blog`, `/blog/{slug}` | Blog with search, tag filter and sorting; reading time, read/unread marks for signed-in users, view counting |
| `/blog/{slug}/card.jpg` | Generated social card (link preview image) for each post |
| `/now` | What I'm working on now, edited in the admin |
| `/projects` | Portfolio projects with technologies and status |
| `/tools` | Small free tools, in the order set in the admin |
| `/run-tools` | Running pace calculator (from the `dregozone/run-tools` package) |
| `/run-tools/race-time-predictor` | 5K, 10K, half and full marathon estimates from one result (Riegel's formula) |
| `/run-tools/split-planner` | Even or negative splits per kilometre or mile for a target time |
| `/contact` | Contact and work-request form, protected by Cloudflare Turnstile; senders get an acknowledgement email |
| `/privacy-policy` | Privacy policy |
| `/feed`, `/sitemap.xml`, `/robots.txt` | RSS feed and SEO files |

The newsletter signup uses double opt-in (`/newsletter/confirm/...`), and every email carries one-click unsubscribe (`/emails/unsubscribe`).

### Admin (`/admin`, one admin account only; everyone else gets 403)

- **Blog posts:** create, edit, preview, publish; an optional AI draft assistant (any OpenAI-compatible endpoint, set by `AI_ASSIST_URL` and `AI_ASSIST_MODEL`)
- **Blog engagement:** who viewed and read which posts
- **Projects** and **tools:** create, edit, delete, order
- **`/now` page** editor
- **Contact messages:** triage by status
- **Newsletter:** subscribers, JSON export, and sending a post to confirmed subscribers
- **Image library:** upload images once and pick them for posts, projects and tools; an image-to-base64 converter

### Signed-in users

Profile, password, appearance and newsletter settings under `/settings`.

## API

- `GET /api/stats/daily?date=YYYY-MM-DD` (`Authorization: Bearer` with `STATS_TOKEN`): sign-ups, logins, active users, newsletter and contact counts for one day (yesterday, London time, by default). Life OS reads this.
- `GET /api/{API_KEY}/contactMessages`: open contact messages.

## Console commands

| Command | What it does |
|---|---|
| `backup:email-db` | Back up the database and email it (to `BACKUP_RECIPIENT_EMAIL`) |
| `contact:remind-unanswered` | Email the admin about work requests unanswered after 48 hours (scheduled daily, 08:45 London) |
| `agent-session:import` | Import a curated, redacted Claude Code session for the home page replay (saved to `resources/data/agent-sessions`) |
| `blog:report-duplicate-views` | Report blog views that look like repeats (reports only) |

Scheduled commands need `php artisan schedule:run` in the server's cron, every minute.

## Running it locally

```bash
composer install          # Flux Pro needs credentials for composer.fluxui.dev
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=DemoContentSeeder   # optional: realistic demo content (refuses to run in production)
npm run build                # or: composer run dev
php artisan serve
```

Optional `.env` settings: `ADMIN_NOTIFY_EMAIL` (sign-up and contact emails), `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY`, `STATS_TOKEN`, `BACKUP_RECIPIENT_EMAIL`, `AI_ASSIST_URL` and `AI_ASSIST_MODEL`, `TOOLS_FOOTER_LINK_LABEL` and `TOOLS_FOOTER_LINK_URL` (the post or project linked from each tool page; the latest post by default).

## Tests

```bash
php artisan test --compact
```

`docs/test-plan.md` lists the user stories and test cases.

## Claude Code cloud sessions

`.claude/hooks/cloud-setup.sh` runs when a Claude Code cloud session starts (only when `CLAUDE_CODE_REMOTE=true`): it checks PHP and its extensions, runs `composer install` and `npm ci`, generates an app key and builds the front end, and prints a one-line summary starting "Cloud setup (Life OS)". `CLAUDE.md` describes how cloud sessions work on issues.
