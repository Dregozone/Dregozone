# Opportunity identification

An investigation of the site as it stands (November 2026, after #88), written for issue #89.
It sets out what the site is for, how it could succeed or fail, how it looks to the people it is
for, and a list of opportunities you can pick from. Each opportunity has an ID (for example
`F1`) so it can be named in a follow-up issue. Nothing in this pull request changes the app.

---

## 1. What the project is for

**Dregozone is Anders Learmonth's personal site:** a portfolio, a blog with a newsletter, a `/now`
page and a few small public tools (a running pace calculator), with a private admin area for the
content.

Read together, the home page ("Got an interesting problem?"), the contact form (work request,
partnership, general) and the `/now` reframe in #86 point to one aim:

> **Show, with real evidence, how one developer builds Laravel products and an AI-assisted
> workflow, so that the right people (clients, collaborators and peers) trust that work, keep
> following it, and get in touch.**

The site's strongest asset is that it *shows* rather than tells: the agent session replay, the
ComfyUI hero recipe, Life OS statistics and the local AI pipeline are proof you rarely see on a
portfolio.

### What success looks like

| # | Success criterion | How you could tell |
|---|---|---|
| S1 | The right people find the site | Search impressions and clicks; links shared on LinkedIn; visits to posts |
| S2 | Within a minute, a visitor understands what Anders does and can see proof | Time on the home page; depth of scroll; clicks into projects or posts |
| S3 | Visitors come back: they subscribe, or follow on RSS | Newsletter sign-ups; returning visitors |
| S4 | The right people get in touch, with enough detail to act on | Contact messages by type, especially work requests with budget and timeline |
| S5 | It stays cheap and pleasant to keep running and keep fresh | Days since the last post or `/now` update; time it takes to publish |
| S6 | It works as a showcase of quality in itself | Lighthouse scores, accessibility, no errors, fast pages |

### What would make it fail

| # | Failure mode | Where the risk is today |
|---|---|---|
| X1 | **Nobody finds it.** Good content that search engines and readers can't discover | No sitemap, no RSS feed, no structured data (see F1, F2, F3) |
| X2 | **Promises it doesn't keep.** "Get more like this in your inbox", but nothing ever arrives | Subscribers are collected but the app can't send them anything (G1) |
| X3 | **Goes stale.** A dated `/now`, months between posts, "currently learning" lists that are years old | Freshness isn't visible to Anders; publishing has some friction (H1, H2) |
| X4 | **Unclear audience.** Hiring, freelance, partnership and personal-growth messages compete | #86 moved away from hiring managers; the home page and contact form still speak to clients (C1) |
| X5 | **Lost leads.** An enquiry gets no reply, or the sender doesn't know it arrived | No acknowledgement email to the sender (C2); messages are triaged by hand |
| X6 | **Embarrassing mistakes.** Errors, drafts leaking, odd numbers | Draft and scheduled posts are reachable by URL (B1); view counts include bots (B3) |
| X7 | **Legal or trust risk** with personal data | Newsletter sign-up has no confirmation step (G2); contact API key travels in the URL (B2) |
| X8 | **Too much to keep up for one person** | Large, bespoke pages. Mitigated by the cloud worker and a strong test suite (333 tests pass) |

---

## 2. Viewpoints

How the site looks to each kind of visitor, and what would make it work better for them.

| Persona | What they want | What works today | What's missing or gets in the way |
|---|---|---|---|
| **Prospective client** (founder or small business with a Laravel or AI problem) | Can he solve my problem? Has he done it before? What does it cost and how do I start? | Strong hero; "Shipped, and still running" projects; work request form with budget and timeline | No project write-ups (problem, approach, outcome); no clear "how working together works"; no reply on submission (C2); no way to book a call (C3) |
| **Agency or partner** looking for a subcontractor or collaborator | Reliability, process, stack fit | Capabilities section, AI pipeline, agent replay | No services or process page; no testimonials (C4) |
| **Fellow developer / peer** (arrives from a post or GitHub) | Useful writing; a way to follow | Blog with tags, search and related posts; good share cards | No RSS (F2); no reading time or table of contents (E2); no code highlighting check (E3); can't follow the series |
| **Recruiter / hiring manager** (still arrives from LinkedIn, even after #86) | A quick read of seniority and experience | `/now`, capabilities | No CV or experience timeline; deliberately de-emphasised in #86, so this is a choice to confirm, not a gap (C1) |
| **Runner** using the pace calculator from search | A fast, correct tool | The tool itself | Only one tool; no "what next" to the rest of the site (D1, D2) |
| **Newsletter subscriber** | Occasional, worthwhile emails | Easy sign-up; one-click unsubscribe | Nothing is ever sent (G1); no confirmation email (G2) |
| **Anders as the editor** | Publish quickly; know what's working; reply to leads | Admin for posts, projects, tools, images; engagement page; daily stats API for Life OS | No "it's been N days" freshness signal (H1); no scheduled publishing that's safe (B1); stats can't show where visitors come from (H3) |
| **Search engines and link previews** | Machine-readable pages | Canonical URLs, Open Graph and Twitter cards, per-post card images | Sitemap, RSS, JSON-LD, `robots.txt` pointing to a sitemap (F1–F3) |

---

## 3. Verified bugs and risks found during the investigation

These are real today and small to fix, so they're worth doing first whatever else you choose.

| ID | Finding | Evidence | Effort |
|---|---|---|---|
| **B1** | **Draft and scheduled posts are reachable by URL.** `/blog/{slug}` binds any post, whatever its status. A draft answers with a **500 error** (the view calls `published_at->format()` on null), and a post scheduled for next week is **publicly readable (200)** before its date. Each visit also adds a view. | `routes/web.php` binds `{post:slug}` with no scope; `App\Livewire\BlogPost::mount()` has no status check. Confirmed with a throwaway test: draft → 500, future-dated → 200. | S |
| **B2** | **The contact messages API key is part of the URL** (`/api/{apiKey}/contactMessages`) and is compared with `!==`. Keys in paths end up in access logs, Cloudflare logs and browser history, and it has no rate limit. | `routes/api.php`. The newer `/api/stats/daily` already does this properly (header token, throttle). | S |
| **B3** | **View counts include bots and repeat refreshes.** Every request increments `views` and inserts a `user_blog_views` row, so "most popular" sorting and the engagement page can be skewed by crawlers. | `BlogPost::mount()` | S |
| **B4** | **Work request fields aren't validated.** `budget`, `timeline` and `projectType` are stored from whatever is posted. | `App\Livewire\Contact` `$rules` | S |
| **B5** | **Some admin areas have no tests:** tools (`ToolForm`, `ToolList`), the image converter and image picker. | `tests/Feature/Admin` | S–M |
| **B6** | **`Website-README.md` is out of date** (says Livewire 3 and Breeze; doesn't mention `/now`, tools, Life OS stats, agent replays). | `Website-README.md` | S |

---

## 4. Opportunities

**Impact** is how much it moves the success criteria in section 1. **Effort**: S = under a day,
M = a few days, L = a week or more. **Fixes** lists the failure modes from section 1 it reduces.

### F. Findability (S1, X1)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **F1** | **XML sitemap** at `/sitemap.xml` (home, now, blog, every published post with `lastmod`, projects, tools), linked from `robots.txt`. | High | S | X1 |
| **F2** | **RSS / Atom feed** for the blog, advertised with `<link rel="alternate">`. Developers follow blogs this way, and it's a free second channel alongside the newsletter. | High | S | X1, X2 |
| **F3** | **Structured data (JSON-LD):** `Person` on the home page (with `sameAs` LinkedIn and GitHub), `BlogPosting` on posts, `BreadcrumbList`. Improves how results look in search. | Medium | S | X1 |
| **F4** | **Per-page descriptions and social cards** for `/projects`, `/tools` and the pace calculator (they currently use the site default). | Low | S | X1 |
| **F5** | **Cross-post and syndicate:** a "canonical URL" note in the admin to copy when reposting to dev.to or LinkedIn articles, so the site keeps the search credit. | Low | S | X1 |

### G. Newsletter that keeps its promise (S3, X2, X7)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **G1** | **Send newsletters from the admin.** At minimum: "email this post to subscribers" on publish (queued, uses the existing `secret_key` unsubscribe link and `emails_sent` count), with a test send to yourself first. Today the site collects addresses and asks people to sign up, but has no way to write to them. | **High** | M | X2 |
| **G2** | **Confirm sign-ups by email (double opt-in)** and record when consent was given. Stops typo and bot addresses, protects sender reputation, and matches UK GDPR / PECR expectations. | High | S–M | X7, X2 |
| **G3** | **Welcome email** after confirming, linking the three best posts. | Medium | S | X2 |
| **G4** | **Say how often** emails come, beside every sign-up form ("about once a month"). | Low | S | X2 |

### C. Turning visitors into conversations (S4, X4, X5)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **C1** | **Decide the primary audience** and make the home page, `/now` and the contact form agree. #86 stepped away from hiring managers; the home page CTA and the work request form speak to clients. Options: (a) freelance and consulting first, (b) peers and personal brand first, (c) both, with a clear "work with me" route. *This one needs your decision before C3, C4 and C5.* | **High** | S (decision) | X4 |
| **C2** | **Acknowledge every contact message** with an automatic email to the sender (what happens next, typical reply time). Today they only see a flash message. | High | S | X5 |
| **C3** | **"Book a call" option** (a Cal.com or Calendly link, or a simple availability note) on the contact page for work requests. | Medium | S | X5 |
| **C4** | **Testimonials / proof strip:** short quotes or "worked with" logos, managed in the admin. | Medium | M | X4 |
| **C5** | **"Working together" page or section:** services, how an engagement runs, typical timelines and starting budget. Lets the budget field be answered with confidence. | Medium | M | X4, X5 |
| **C6** | **Lead status in Life OS:** the admin already tracks message status; add a reminder when a work request hasn't been replied to in 48 hours (email or the daily stats API). | Medium | S | X5 |

### P. Projects as evidence (S2)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **P1** | **Project case-study pages** (`/projects/{slug}`): problem, approach, stack, screenshots, outcome, and what was learned. Projects are currently cards with a description and links, so the depth that persuades a client has nowhere to live. | **High** | M | X4 |
| **P2** | **Link projects to posts** (a post can belong to a project), so a case study shows "writing about this" and a post shows the project. | Medium | S–M | — |
| **P3** | **More agent replays**, each linked to the pull request it produced. Two exist; the importer (`agent-session:import`) makes more cheap. It's the most distinctive proof on the site. | Medium | S each | X4 |

### E. Reading experience (S2, S3)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **E1** | **Subscribe call-to-action inside long posts** (after the first third), not only at the end. | Medium | S | X2 |
| **E2** | **Reading time and a table of contents** for long posts; "updated on" when edited. | Medium | S | — |
| **E3** | **Code blocks:** syntax highlighting and a copy button (there is no highlighter in the front end today). | Medium | S–M | — |
| **E4** | **Series:** group posts into a named series with previous / next links. | Low | M | — |
| **E5** | **Better related posts:** rank by how many tags match rather than "any tag, then anything". | Low | S | — |

### D. Tools (S1, S2)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **D1** | **More small tools** in the same mould (split-time / negative-split planner, race-time predictor, unit converters), each its own page with its own description. Small, useful tools bring in steady search traffic. | Medium | S–M each | X1 |
| **D2** | **"Made by Anders" footer on each tool** pointing to a relevant post or project, so tool visitors find the rest of the site. | Low | S | X1 |
| **D3** | **Shareable tool results** (put inputs in the query string, so a pace can be linked). | Low | S | — |

### H. Keeping it fresh and measurable (S5, X3, X8)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **H1** | **Freshness signals:** add "days since last post" and "days since `/now` was updated" to the daily stats API (for Life OS) and the admin, and show "last updated" on `/now`. | High | S | X3 |
| **H2** | **Safe scheduled publishing:** once B1 is fixed, scheduling a post for a future date becomes a real feature; add a "scheduled" badge in the admin list and send the newsletter (G1) when it goes live. | Medium | S | X3 |
| **H3** | **Privacy-friendly analytics** (Plausible, Fathom or Cloudflare Web Analytics) for referrers and top pages, so you can see which posts and channels bring people. Update the privacy policy and cookie banner to match. | Medium | S | S1 |
| **H4** | **Edit `/now` from the admin** rather than in code, so it's quicker to keep current. | Medium | M | X3 |
| **H5** | **Draft assistant** using your local AI pipeline: excerpt, tags and social description suggestions in the post form. Fits the site's story and saves time. | Low–Medium | M | X3 |
| **H6** | **Scheduled backups:** `backup:email-db` exists but nothing in the app schedules it (no `Schedule` entries). Confirm it runs from cron on the server, or add it to `routes/console.php`. | Medium | S | X8 |

### Q. Quality as a showcase (S6)

| ID | Opportunity | Impact | Effort | Fixes |
|---|---|---|---|---|
| **Q1** | **Performance budget in CI:** a Lighthouse run on the home page and a post (the hero video and motion are heavy), failing the build if scores drop. | Medium | M | X6 |
| **Q2** | **Accessibility pass:** automated axe checks on public pages in the test suite. `prefers-reduced-motion` is already handled in `aurora.css` and `motion.js`; a test would keep it that way. | Medium | S–M | X6 |
| **Q3** | **Branded 404 and 500 pages** that point back to posts and projects. | Low | S | X6 |

---

## 5. Recommended order

A suggested order, picking high impact and low effort first. Each line could be one pull request.

**Wave 1: fix what's broken and get found (all S, can merge in any order)**

1. **B1 + B2 + B4**: hide unpublished posts, move the contact API key to a header with a throttle, validate the work request fields.
2. **F1 + F2 + F3**: sitemap, RSS feed and JSON-LD.
3. **C2**: acknowledgement email to people who get in touch.
4. **B3**: ignore bots and repeat views in the counts.
5. **H1 + H6**: freshness numbers in the daily stats; make sure backups are scheduled.

**Wave 2: keep the promises (needs your decision on C1 first)**

6. **G2 + G1 + G3**: confirmed sign-ups, then sending posts to subscribers, then a welcome email.
7. **C1**, then **C5 / C3**: settle the audience, then the "working together" route and a booking link.
8. **P1 + P2**: project case-study pages linked to posts.

**Wave 3: deepen and polish**

9. **E1–E3**, **P3**, **H3**, **D1–D2**, then **Q1–Q3**, **H4**, **H5**, **E4–E5**, **C4**, **B5**, **B6**.

---

## 6. Decisions that are yours

- **C1, who the site is mainly for.** It changes the copy, the contact form and whether C3–C5 are
  worth building.
- **G1, how newsletters are sent:** from the app (Laravel mail and queues, needs a sending service
  such as Postmark or SES) or through an external service (Buttondown, ConvertKit), with the site
  only collecting addresses.
- **H3, whether to add analytics at all**, and which one, given the privacy policy.
