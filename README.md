# SkillSwap - Student Skill Exchange Platform

**Course:** Network and Web Programming (CNC111) - E-JUST
**Phase:** 2 (PHP server side, MySQL database, XML and JSON AJAX)

SkillSwap lets university students exchange skills instead of paying for courses.
Each student lists the skills they can teach and the skills they want to learn,
and the site matches students whose lists fit together in both directions.

Phase 1 was six HTML pages with JavaScript over `localStorage`. Phase 2 keeps the
same six pages and the same design, and moves the data to a real database with a
PHP server side.

---

## 1. What is new in Phase 2

| Phase 1 | Phase 2 |
| --- | --- |
| `index.html`, `auth.html`, ... | `index.php`, `auth.php`, ... with shared `includes/header.php` and `includes/footer.php` |
| Data in browser `localStorage` (`js/backend.js`) | MySQL tables through PDO (`includes/data.php`) |
| Password hashed in the browser with SHA-256 | `password_hash()` / `password_verify()` on the server |
| No login state outside the browser | PHP session + route guard (`require_login()`) |
| Matching calculated in the browser | Matching calculated in PHP and fetched as **JSON** (`api/matches.php`) |
| Requests read from `localStorage` | Requests read as **XML** (`api/requests.php`) |
| Client-side validation only | Client-side **and** server-side validation with regular expressions |

The design, the pages, the CSS and the features are unchanged.

---

## 2. Folder structure

```
skillswap_phase2/
├── index.php              home page (public)
├── auth.php               login and sign up
├── dashboard.php          my profile (protected)
├── matches.php            find matches (protected)
├── profile.php            student profile + send request (protected)
├── requests.php           received / sent requests (protected)
├── logout.php             ends the session
├── database.sql           MySQL schema + demo data (import this in phpMyAdmin)
├── database.sqlite.sql    the same tables for the SQLite switch
├── README.md              this file
├── css/
│   └── style.css          the whole design (unchanged from Phase 1)
├── js/
│   ├── validation.js      client-side validation rules
│   ├── api.js             fetch() helpers for JSON and XML
│   └── app.js             page controllers (one function per page)
├── includes/
│   ├── config.php         database settings and the MySQL / SQLite switch
│   ├── db.php             the PDO connection
│   ├── functions.php      escaping, sessions, validation, JSON/XML output
│   ├── data.php           every SQL query and the matching logic
│   ├── header.php         document head + navigation bar
│   └── footer.php         footer + script tags
├── api/
│   ├── matches.php        JSON endpoint: the match list
│   ├── requests.php       XML endpoint: received / sent requests
│   ├── respond.php        JSON endpoint: accept or reject a request
│   └── profile.php        JSON endpoint: save the profile
└── docs/
    ├── code-map.md        what every file does, and the request flow
    └── screenshots/       one screenshot per page
```

---

## 3. What you need

* **XAMPP** (Apache + MySQL + PHP 8) - the normal course setup.
* A browser (Chrome, Edge or Firefox).
* Nothing else. No composer, no npm, no frameworks.

---

## 4. Setup with XAMPP (numbered steps)

1. **Start XAMPP.** Open the XAMPP Control Panel and press **Start** next to
   **Apache**, then next to **MySQL**. Both should turn green.

2. **Copy the project into `htdocs`.** Put the `skillswap_phase2` folder inside
   `C:\xampp\htdocs\`, so you have `C:\xampp\htdocs\skillswap_phase2\index.php`.

3. **Open phpMyAdmin.** Go to <http://localhost/phpmyadmin>.

4. **Import the database.** Click the **Import** tab, press **Choose File**,
   select `database.sql` from the project folder, and press **Go**.
   The script creates the database `skillswap`, the four tables and the six demo
   students. If you import it twice it simply rebuilds the tables.

5. **Check the settings.** Open `includes/config.php`. The default values match a
   normal XAMPP install, so nothing needs changing:

   ```php
   const DB_DRIVER = 'mysql';
   const DB_HOST   = '127.0.0.1';
   const DB_NAME   = 'skillswap';
   const DB_USER   = 'root';
   const DB_PASS   = '';        // XAMPP's root user has no password
   ```

   If your MySQL root user has a password, put it in `DB_PASS`.

6. **Open the site.** Go to <http://localhost/skillswap_phase2/index.php>.

7. **Log in.** Click **Login / Sign Up**, then **Fill demo login**, then **Login**.
   Or type one of the demo accounts from section 6.

8. **Try the workflow.** Open **Find Matches**, search for a skill, open a
   student profile, send a request, then open **My Requests** and accept or reject
   the request that is waiting there.

---

## 5. Running it on SQLite instead (no MySQL)

The project can run on a single SQLite file, which is handy for a quick test on a
machine where MySQL is not running. The code is the same; only the driver changes.

1. Open `includes/config.php`.
2. Change one line: `const DB_DRIVER = 'sqlite';`
3. Open the site. The first visit creates `database/skillswap.sqlite` from
   `database.sqlite.sql`, including the demo students.
4. To start again from empty data, delete `database/skillswap.sqlite`.

On a hosted server without XAMPP you can also run it with PHP's built-in server:

```bash
php -S 127.0.0.1:8000 -t skillswap_phase2
```

then open <http://127.0.0.1:8000/index.php>.

---

## 6. Demo accounts

All six accounts use the same password: **`Demo@1234`**

| E-mail | Name | Can teach | Wants to learn |
| --- | --- | --- | --- |
| sara@ejust.edu.eg | Sara Ali | Photoshop, Graphic Design | C++, Python |
| ahmed@ejust.edu.eg | Ahmed Hassan | C++, Data Structures | Photoshop, English |
| mona@ejust.edu.eg | Mona Tarek | English, Presentation Skills | Python, Excel |
| omar@ejust.edu.eg | Omar Khaled | Python, Excel | Presentation Skills, Graphic Design |
| laila@ejust.edu.eg | Laila Mahmoud | Video Editing, Arabic Calligraphy | C++, English |
| youssef@ejust.edu.eg | Youssef Adel | JavaScript, HTML & CSS | Video Editing, Photoshop |

Sara and Ahmed are a **two-way match**: Sara teaches Photoshop that Ahmed wants,
and Ahmed teaches C++ that Sara wants. Ahmed also has a pending request waiting
for Sara, so the requests page is not empty on the first login.

Passwords are stored as bcrypt hashes (`password_hash()`), never as plain text.

---

## 7. Where each rubric item is implemented

| Rubric item | Where to look |
| --- | --- |
| HTML: readable code, indentation, comments | every `.php` page and `includes/header.php`, `includes/footer.php` |
| HTML: well-formed syntax, closed tags, lowercase, nesting | the six pages; markup comes from the two shared includes |
| HTML: content separated from presentation | no `style` attributes anywhere, all styling in `css/style.css` |
| CSS: external stylesheet, responsive, selectors | `css/style.css` (design tokens, grid/flexbox, media queries at 900px and 720px) |
| JavaScript: functions with parameters and return values | `js/app.js` (`h()`, `resourceItem()`, `renderList()` ...) |
| JavaScript: separate behaviour file, modular | `js/app.js`, `js/api.js`, `js/validation.js` |
| Validation: client-side **and** server-side | `js/validation.js` and `includes/functions.php` |
| Validation: regular expressions | `PATTERNS` in `js/validation.js`; `check_name()`, `check_email()`, `check_skill()`, `check_url()` in `includes/functions.php` |
| Validation: clear messages | `.field-error` messages under each field, plus `#profile-alert` and the toast |
| AJAX: JSON data interchange | `api/matches.php` (server) and `matchesPage()` in `js/app.js` (fetch + `response.json()`) |
| AJAX: XML data interchange and parsing | `api/requests.php` (server) and `requestsPage()` in `js/app.js` (`DOMParser`) |
| Server side: PHP | all `.php` files; `includes/db.php` and `includes/data.php` hold the database work |
| Database: simple related tables | `database.sql`: `users`, `skills`, `resources`, `requests` with foreign keys |
| Functionality: all features working | login, profile, skills, resources, teaching preference, matching, requests |
| UX and design: responsive, cross-browser | `css/style.css`; tested at 1280px and 390px in Chrome |
| Documentation: requirements, UML, stakeholders, functional and non-functional requirements | the Phase 2 documentation document, plus `docs/code-map.md` here |

---

## 8. Security in this project

* **Prepared statements everywhere.** Every query in `includes/data.php` uses `?`
  placeholders, so user input never becomes part of the SQL text.
* **Passwords are hashed** with `password_hash()` (bcrypt) and checked with
  `password_verify()`. No password is ever sent back to the browser.
* **Output is escaped** with `htmlspecialchars()` through the `e()` helper on
  every value printed into HTML. The browser side inserts data with
  `textContent`, never `innerHTML`.
* **Sessions guard the protected pages.** `require_login()` sends a guest to
  `auth.php?next=...` and the session id is regenerated after login.
* **Links must be http or https.** `check_url()` rejects `javascript:` and other
  schemes on the server, and `js/validation.js` rejects them in the browser too.
* **The client is never trusted.** Registration, login, the profile save, the
  request form and the accept/reject action are all checked again in PHP.

---

## 9. If something does not work

| Problem | Fix |
| --- | --- |
| "Could not connect to MySQL" | Start MySQL in XAMPP and import `database.sql` |
| "Unknown database 'skillswap'" | Import `database.sql` in phpMyAdmin |
| The page shows PHP code instead of the site | You opened the file directly, not through Apache. Use `http://localhost/skillswap_phase2/` |
| Login says "Incorrect e-mail or password" | Use a demo account from section 6, password `Demo@1234` |
| The match list stays on "Loading matches..." | JavaScript is off, or `api/matches.php` is not reachable |
| Port 80 is busy | Stop the other program (often Skype or IIS), or change Apache's port in XAMPP |

---

## 10. Authors

SkillSwap is a team project for CNC111: Rodayna Mostafa, Sohayla Gad and
Yasmin Mohamed.
