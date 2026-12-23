# SkillSwap - code map

A short guide to every file in the project: what it does, and where to look when
you need to change something.

---

## 1. Pages (what the visitor sees)

| File | Access | What it does |
| --- | --- | --- |
| `index.php` | public | Landing page: hero, three steps, the Sara/Ahmed example, feature cards |
| `auth.php` | public | Login and Sign Up. Both forms post to this page, PHP validates them, then the student is redirected |
| `dashboard.php` | logged in | My profile: about me, skills, resources, teaching preference, completeness bar |
| `matches.php` | logged in | Find matches: search box, two-way filter, match cards (loaded as JSON) |
| `profile.php` | logged in | One student's public profile and the exchange request form |
| `requests.php` | logged in | Received and Sent tabs with Accept and Reject (loaded as XML) |
| `logout.php` | logged in | Destroys the session and returns to the home page |

Every page starts with `require __DIR__ . '/includes/data.php';`, sets `$pageId`
and `$pageTitle`, and then includes `includes/header.php` and
`includes/footer.php`. The navigation bar and the footer are therefore written
once, not six times.

Protected pages call `require_login()` as their first line. A guest is sent to
`auth.php?next=<page>` and comes back to that page after logging in.

---

## 2. Shared PHP code (`includes/`)

| File | Purpose |
| --- | --- |
| `config.php` | The only file that normally needs editing: database driver (`mysql` or `sqlite`), host, database name, user, password, and the limits used by the validation (60 characters for a name, 300 for a bio, and so on) |
| `db.php` | `db()` returns one shared PDO connection. On the SQLite driver it also builds the database file from `database.sqlite.sql` the first time |
| `functions.php` | Escaping (`e()`), sessions (`start_session`, `flash_set`, `flash_get`), redirects (`redirect`, `safe_next`), text cleaning, the server-side validation rules, the small view helpers (`field_error`, `initials`, `pref_label`) and the JSON/XML output functions |
| `data.php` | The data access layer: every SQL query (users, skills, resources, requests), the session user (`current_user`, `require_login`) and the matching logic (`compare_users`, `matches_for`) |
| `header.php` | `<!DOCTYPE html>`, `<head>`, and the navigation bar. It asks the session who is logged in, so the bar shows either the guest links or the student links |
| `footer.php` | Footer, the toast element and the three script tags |

### The matching rule

`compare_users($me, $other)` returns:

* `youCanTeach` - skills I teach that the other student wants to learn
* `theyCanTeach` - skills the other student teaches that I want to learn
* `reciprocal` - true when both lists are not empty
* `score` - the number of matched skills

`matches_for()` keeps the students with a score above zero, applies the search
text and the "two-way only" filter, then sorts: two-way matches first, then the
higher score, then the name.

---

## 3. AJAX endpoints (`api/`)

| File | Format | Called from | Answer |
| --- | --- | --- | --- |
| `api/matches.php` | **JSON** | `matchesPage()` in `js/app.js` with `fetch()` and `response.json()` | `{ ok, count, hasSkills, matches: [...] }` |
| `api/requests.php` | **XML** | `requestsPage()` in `js/app.js` with `fetch()` and `DOMParser` | `<requests box="received" received-count="1" ...><request id="1" status="pending" ...><message>...</message></request></requests>` |
| `api/respond.php` | JSON | `requestsPage()` (Accept / Reject buttons) | `{ ok, status, pending }` |
| `api/profile.php` | JSON | `dashboardPage()` (Save profile) | `{ ok, message, completeness, user }` or `{ ok: false, errors: {...} }` |

All four start by checking the session. A request without a login gets
`401` and a JSON (or XML) error, never a page of HTML.

The XML is built with `DOMDocument`, so a message that contains `<` or `&` is
escaped correctly and the answer is always valid XML.

### Flow of one AJAX call

```
browser (js/app.js)
   -> SkillSwapAPI.getJson('matches.php', { q, reciprocal })
      -> fetch('api/matches.php?q=...&reciprocal=1')
         -> PHP: current_user() -> matches_for() -> json_out()
      <- { ok: true, matches: [...] }
   -> cards built with document.createElement and textContent
```

The two list pages show a loading block while the call runs, an error block with
a **Try again** button when it fails, and an empty state when there is nothing to
show.

---

## 4. JavaScript (`js/`)

| File | Purpose |
| --- | --- |
| `validation.js` | The client-side rules: `Validation.name`, `.email`, `.password`, `.confirm`, `.major`, `.skill`, `.url`, `.resourceTitle`, `.message`. Each returns an empty string when the value is fine, or the message to show. It also places the message under the right field |
| `api.js` | The only place that calls `fetch()`: `getJson`, `getXml`, `postJson` |
| `app.js` | One function per page (`homePage`, `authPage`, `dashboardPage`, `matchesPage`, `profilePage`, `requestsPage`), chosen from `<body data-page="...">`. Shared helpers (`h()`, `toast()`, `initials()`, `resourceItem()`) are at the top |

`js/app.js` inserts every value from the database with `textContent`, so a name
or a message cannot inject HTML into the page.

---

## 5. Database

Four tables, created by `database.sql` (MySQL) or `database.sqlite.sql` (SQLite).

```
users                     skills                    resources
-----                     ------                    ---------
id (PK)                   id (PK)                   id (PK)
name                      user_id (FK -> users)     user_id (FK -> users)
email (unique)            name                      type  (course|website|video|book|notes)
password_hash             kind  (teach|learn)       title
major, year                                         url
bio, experience
teaching_pref (one-on-one|resources|both)
created_at

requests
--------
id (PK)
from_id (FK -> users)
to_id   (FK -> users)
offered_skill, requested_skill
message
status (pending|accepted|rejected)
created_at, decided_at
```

* One row per skill, with `kind` saying whether it belongs to "I can teach"
  (`teach`) or "I want to learn" (`learn`).
* A skill can appear only once per student and per list (`UNIQUE (user_id, name, kind)`).
* Deleting a student deletes their skills, resources and requests
  (`ON DELETE CASCADE`).
* The six demo students, their 24 skills, their 8 resources and one pending
  request are inserted at the end of the script.

---

## 6. Where the validation happens twice

| Field | Browser (`js/validation.js`) | Server (`includes/functions.php`) |
| --- | --- | --- |
| Full name | `Validation.name` | `check_name()` |
| E-mail | `Validation.email` | `check_email()` |
| Password | `Validation.password` | `check_password()` |
| Major | `Validation.major` | `check_major()` |
| Skill name | `Validation.skill` | `check_skill()` |
| Resource link | `Validation.url` | `check_url()` |
| Resource title | `Validation.resourceTitle` | `check_resource_title()` |
| Message | `Validation.message` | `check_message()` |

The same rules are written in both places on purpose: the browser version makes
the page friendly, the PHP version makes it safe.

---

## 7. Design

`css/style.css` is the Phase 1 stylesheet, unchanged apart from a small
"Phase 2 additions" section at the end (`.field-error`, the red border on an
invalid field, `.mb-0`, and a wrap rule for a long e-mail address). It still uses
design tokens, grid and flexbox, and the two media queries at 900px and 720px,
so the layout behaves the same at desktop, tablet and phone widths.

---

## 8. Screenshots

`docs/screenshots/` holds one full-page screenshot per page, taken in Chrome at
1280px wide, plus the mobile views at 390px:

```
01-home.png              06-profile.png
02-login.png             07-requests.png
03-dashboard.png         08-requests-accepted.png
04-matches.png           09-mobile-home.png
05-matches-search.png    10-mobile-matches.png
                         11-mobile-dashboard.png
```
