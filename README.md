# Online store

An online shop with a customer storefront and an admin panel, for any kind of product. It ships with
sample catalogues for food (pickles, snacks, spices) and clothing (readymades, dress materials).

PHP 8.3 or newer, MySQL 8 (or MariaDB 10.6+), Tailwind CSS 4 and plain JavaScript. No framework.

## One copy per shop

Each business gets its own copy of the code, its own database and its own domain. The name, logo,
colours, labels, contact details, company details and footer are all set in the admin panel, so the
code stays the same for every shop.

## Install

1. Create an empty MySQL database and a user for it.
2. Point the website's folder (document root) at `public/`. If your host can't do that, upload everything
   to the site root; the included `.htaccess` sends visitors to `public/` and keeps the rest private.
   This needs Apache with `mod_rewrite` and `AllowOverride All`.
3. Install the libraries:

   ```bash
   composer install --no-dev
   ```

4. Create the settings file, then fill in `APP_URL` and the `DB_` values in `.env`:

   ```bash
   php bin/install.php
   ```

5. Create the tables and the first admin. Leave out `--demo` to start empty, or use `--demo=clothing`:

   ```bash
   php bin/install.php --demo=food
   ```

6. Make `storage/` and `public/uploads/` writable by the web server.

Keep a safe copy of `APP_KEY` from `.env`. Without it the saved SMTP and SMS details can't be read.

On nginx, use `root .../public;` and `try_files $uri /index.php$is_args$args;`, run PHP only for
`/index.php`, and never for `/uploads/`.

### Updating through cPanel Git

`.cpanel.yml` copies the code to the site and installs the libraries when you press **Deploy HEAD Commit** in
**Git Version Control**. The folder is set by `DEPLOYPATH` in that file. It leaves `.env`, uploads and logs alone.

## Before you open

Sign in at `/admin/login`, then in **Settings**:

1. **Email and SMS**: enter your SMTP details and send a test. Customers can't sign up until email works,
   because every sign-up needs an email code.
2. **Store**, **Home page and labels**, **Contact and company**, **Footer**, **Delivery**.
3. **Pages**: replace the placeholder text for delivery, returns, privacy and terms.

### Mobile codes by SMS

These are off until you turn them on. In **Settings > Email and SMS** describe your provider's API using
`{mobile}`, `{otp}` and `{store}`. An example for a JSON API:

| Setting | Example |
|---|---|
| SMS API address | `https://api.provider.example/send` |
| Method, format | POST, JSON |
| Extra headers | `authkey: your-key` |
| Body | `{"template_id":"123","mobile":"{mobile}","otp":"{otp}"}` |

Save, send a test SMS, then tick **Require a mobile code at sign-up**. `{mobile}` is sent with the country
code and no plus sign.

## Roles

| Role | Can do |
|---|---|
| Customer | Shop, track and cancel orders, manage profile and addresses |
| Staff | Orders, products, categories and stock |
| Admin | Everything, including reports, users, pages and settings |

## Orders

Placed > Confirmed > Packed > Dispatched > Out for delivery > Delivered. Stock is taken when an order is
placed and returned when it is cancelled. Marking an order delivered marks its cash as paid. Cash on delivery
is the only payment method; online payment is shown as "Coming soon".

## Security

- Passwords are hashed with bcrypt. One-time codes are stored as keyed hashes, last 10 minutes and allow 5 tries.
- Sign-in, codes and password checks are rate limited.
- All queries use prepared statements, all output is escaped, every form has a CSRF token, and a strict
  Content Security Policy blocks inline scripts.
- Uploaded images are re-encoded and renamed, and scripts can't run from the uploads folder.
- Blocking a user or changing a password signs that account out everywhere. Admin sessions end after an hour idle.
- SMTP and SMS secrets are encrypted and never shown again after saving.

Use HTTPS, and start `APP_URL` with `https://`: that turns on secure cookies and HSTS. Rate limits use the visitor's
IP address, so behind a proxy such as Cloudflare, configure the web server to restore the real one (`mod_remoteip`).
Back up the database and `public/uploads/` regularly.

## Development

Set `APP_ENV=local`, `MESSAGE_DRIVER=log` and `APP_URL=http://127.0.0.1:8080` in `.env`. Emails and SMS then go to
`storage/logs/messages.log`, which is where you find sign-up codes.

```bash
php -S 127.0.0.1:8080 -t public
```

After changing classes in a view, rebuild the CSS (`npm install` once first). The built file is committed, so servers don't need Node:

```bash
npm run build
```

End-to-end test, against a local store with the food sample data:

```bash
ADMIN_EMAIL=you@example.com ADMIN_PASSWORD=your-password php tests/e2e.php
```

| Folder | Holds |
|---|---|
| `app/Controllers`, `app/Views` | Pages |
| `app/Services` | Cart, orders, stock, sign-in, codes, settings |
| `app/Core` | Router, database, sessions, encryption |
| `app/routes.php` | Every address and who may open it |
| `database/schema.sql` | Tables |
