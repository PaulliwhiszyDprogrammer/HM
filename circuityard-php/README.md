# CircuitYard (PHP Edition)

A local marketplace for electronics — phones, laptops, home appliances, and
accessories. Buyers browse, search, and filter listings, then chat with sellers
before agreeing on a deal. Sellers post ads with 3–5 photos, manage their
listings, and can feature a listing to bump it to the top of the homepage.

Built with **HTML, Bootstrap 5, vanilla JavaScript, and PHP** (PDO + MySQL) —
no frameworks, no build step. PHP handles reusable page structure (header,
footer, navbar, product cards) via includes; JavaScript handles the interactive
bits (image previews, live listing preview, chat polling).

## Stack

- **Backend:** PHP 8+ with PDO, MySQL
- **Frontend:** Bootstrap 5 (via CDN), Bootstrap Icons, vanilla JavaScript
- **Chat:** AJAX polling every 3 seconds (no WebSocket server needed — plain
  PHP hosting can run this as-is)

## Project structure

```
circuityard-php/
├── config/
│   ├── app.php            BASE_URL and upload path settings
│   └── database.php       PDO connection
├── includes/
│   ├── init.php           bootstrap — include this at the top of every page
│   ├── functions.php      helpers: formatting, flash messages, constants
│   ├── auth.php           session/auth helpers (currentUser, requireLogin…)
│   ├── header.php         opens <html>, loads Bootstrap + custom CSS
│   ├── navbar.php         top navigation, role-aware links, unread badge
│   ├── footer.php         closes <html>, loads JS
│   └── product-card.php   reusable listing card (used on 3 different pages)
├── auth/                  register.php, login.php, logout.php
├── seller/                dashboard, create/edit listing, delete, mark sold,
│                          public seller profile
├── api/                   AJAX endpoints: send-message, get-messages, report
├── assets/
│   ├── css/style.css      all custom styling
│   ├── js/                main.js, image-preview.js, chat.js
│   └── uploads/listings/  seller-uploaded photos land here
├── database/
│   ├── schema.sql         run this first
│   └── seed.php           run this second (creates demo accounts/listings)
├── index.php               homepage — browse/search/filter
├── listing.php             product detail page
├── messages.php            conversation list
├── chat.php                chat thread
└── profile.php              logged-in user's own profile
```

## Getting started

You'll need **PHP 8+** and **MySQL** (or MariaDB). The easiest way to get both
on your own computer is **XAMPP** (Windows/Mac/Linux) or **MAMP** (Mac) — both
bundle Apache, PHP, and MySQL together with a simple installer.

### 1. Install XAMPP (or MAMP)

- Download from https://www.apachefriends.org (XAMPP) or https://www.mamp.info (MAMP)
- Install it, then start **Apache** and **MySQL** from the control panel

### 2. Set up the database

Open **phpMyAdmin** (XAMPP's control panel has a button for this, usually at
`http://localhost/phpmyadmin`):

1. Click **Import**, choose `database/schema.sql` from this project, and run it.
   This creates the `circuityard` database and all its tables.
2. Then run the seed script to create demo accounts and sample listings. Open a
   terminal in the project folder and run:
   ```bash
   php database/seed.php
   ```
   (If `php` isn't recognized, use the full path to XAMPP's PHP — e.g. on
   Windows that's usually `C:\xampp\php\php.exe database\seed.php`.)

### 3. Place the project where your server can see it

- **XAMPP:** copy the `circuityard-php` folder into XAMPP's `htdocs` folder
  (e.g. `C:\xampp\htdocs\circuityard-php` or `/Applications/XAMPP/htdocs/circuityard-php`)
- Since the app now lives in a subfolder, open `config/app.php` and change:
  ```php
  define('BASE_URL', '');
  ```
  to:
  ```php
  define('BASE_URL', '/circuityard-php');
  ```

### 4. View it

Open your browser to:
```
http://localhost/circuityard-php/
```

**Demo logins** (password for both is `password123`):
- `amaka@example.com` — verified seller, has active listings
- `tunde@example.com` — buyer account, good for testing chat

### Alternative: PHP's built-in server (no Apache needed)

If you'd rather skip Apache entirely, PHP has a built-in dev server. From the
project root:
```bash
php -S localhost:8000
```
Then visit `http://localhost:8000/` — and leave `BASE_URL` as `''` in
`config/app.php`, since the project is already at the server's root this way.
You'll still need MySQL running separately (XAMPP/MAMP's MySQL works fine for
this, just skip starting Apache).

### Database credentials

By default the app connects with `DB_HOST=localhost`, `DB_NAME=circuityard`,
`DB_USER=root`, `DB_PASS=''` (XAMPP/MAMP's defaults). If your MySQL setup uses
different credentials, edit `config/database.php` directly, or set environment
variables (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) if your host supports it.

## What's included

**Accounts**
- Sign up as a buyer or seller (role chosen at registration)
- Sessions via PHP's built-in session handling; passwords hashed with `password_hash()`

**Seller listings**
- Title, price (₦), category, condition (New/Used), brand, description, location
- 3–5 photos per listing, JPG/PNG only, validated client-side (instant feedback)
  and server-side (the real gate — never trust the browser alone)
- Live preview card that updates as you type, before you publish
- Edit listings (swap photos in/out, change any field), delete, or mark sold
- "Feature this listing" checkbox — featured items show in a dedicated strip
  at the top of the homepage
- **Spam limiting:** max 15 active listings per seller, and a 2-minute cooldown
  between new posts (both configurable in `includes/functions.php`)

**Buyer experience**
- Browse, keyword search, and filter by category, condition, location, max price
- Product detail page with a clickable image gallery
- "Message seller" starts a chat; "Show phone number" reveals contact info on click
- Public seller profile page listing everything else that seller has for sale

**Chat**
- Real-time-feeling messaging via AJAX polling (checks for new messages every
  3 seconds) — works on any plain PHP host, no special server process needed
  or supported the way Node/WebSockets chat would be
- Conversation list with unread counts; a badge in the navbar shows total unread
- Timestamps on every message

**Safety features**
- Seller verification badge (`is_verified` on the `users` table) — shown next
  to a seller's name and on their listing cards. There's no self-serve
  verification flow built in this version; toggle it directly in the database
  or build an admin panel if you want sellers to apply for it.
- "Report this listing" button on every listing (not shown on your own) — logs
  to the `reports` table for you to review
- Spam-limiting rules described above

## Notes on going to production

- Set real MySQL credentials via environment variables rather than committing
  them to `config/database.php`
- Serve the app over HTTPS — most hosts (and Apache/Nginx configs) handle this
  for you once you have a domain and certificate
- Move `assets/uploads/listings` to cloud storage (S3, Cloudflare R2, etc.) if
  you deploy somewhere that doesn't persist local files between deploys
- Reviewing/moderating reported listings currently means querying the
  `reports` table directly — worth building a small admin view if reports
  become frequent
- The chat's 3-second polling is simple and reliable but not instantaneous;
  if you outgrow it, a proper WebSocket server (outside plain PHP hosting) is
  the next step up
- `MAX_ACTIVE_LISTINGS_PER_SELLER` and `LISTING_COOLDOWN_SECONDS` in
  `includes/functions.php` are deliberately simple anti-spam rules — real abuse
  will need more (rate limiting by IP, CAPTCHA on registration, etc.)

## Design notes

Same visual identity as the rest of the CircuitYard project: monospaced
"spec-tag" price badges (like a spec sheet on gadget packaging), a dot-grid
texture nodding to circuit boards, and a graphite/signal-green palette instead
of a generic storefront look. Fonts: Space Grotesk (headings), Inter (body),
JetBrains Mono (prices/specs) — loaded from Google Fonts, so an internet
connection is needed the first time a page loads (same for the Bootstrap CDN
links). Everything else — browsing, posting, chatting — works entirely on
your own machine and database once the page has loaded.
