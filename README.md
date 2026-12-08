# ASK Photos — Prints & Services

Online print shop and service booking for ASK Photos (Sianeh), a documentary photographer in Accra.

## Setup (XAMPP)

1. Start Apache and MySQL in XAMPP.
2. Import `database/install.sql` in phpMyAdmin, or run
   `/Applications/XAMPP/xamppfiles/bin/mysql -uroot < database/install.sql`.
   This **drops and recreates** the `askphotos` database with sample data.
3. Open http://localhost/E-commerce-Final-Project-2026/
4. Admin sign-in: `admin@askphotos.local` / `ChangeMe123!`
5. For payments, copy `core/paystack_config_example.php` to `core/paystack_config.php` and add Paystack **test** keys.
   For a different database login, copy `core/db_cred_example.php` to `core/db_cred.php`.
6. Optional — Google sign-in on Login / Create account:
   - Copy `core/google_config_example.php` to `core/google_config.php`.
   - In [Google Cloud Console → Credentials](https://console.cloud.google.com/apis/credentials), create an
     OAuth client (Web application).
   - Authorized JavaScript origins: `http://localhost`
   - Authorized redirect URI:
     `http://localhost/E-commerce-Final-Project-2026/actions/google_callback_action.php`
   - Paste the Client ID and Client secret into `google_config.php`.
7. Email (activation, password reset, receipts) needs SMTP:
   - Live host: set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`
     (Gmail: `smtp.gmail.com`, `587`, `Askphotoscompany@gmail.com`, a Gmail app password).
   - Local: copy `core/smtp_config_example.php` to `core/smtp_config.php` and paste the same app password.
   Email sign-up stays inactive until the activation link in that email is opened; then sign in.

## Structure

```
views/        pages (storefront, views/admin/, views/layout/, views/partials/)
actions/      form handlers: validate input, call a controller, redirect or reply with JSON
controllers/  business rules (cart, checkout & payment, bookings, accounts, prints)
classes/      models: one per area, SQL with prepared statements (extend core/Database)
core/         bootstrap (session, CSRF, roles), config, helpers, Paystack, mailer
database/     install.sql
css/          tokens → base → components → store / admin
js/app.js     AJAX forms, add to cart, variant picker with live price and preview
```

## How payments work

- **Prints:** cart → checkout (guest or signed in) → Paystack → `verify_payment_action.php`.
  `paystack_webhook.php` confirms the same payment server-to-server if the buyer closes the tab.
  Order numbers look like `ASK-0001`; guests get a private tracking link.
- **Fixed-price services:** booking form → Paystack straight away.
- **Custom services:** enquiry only. Cianeh replies by email, then sets the amount and clicks
  "Send payment link" in Admin → Bookings. Nothing is sent automatically. References look like `ASKB-0001`.

Webhook URL to register in the Paystack dashboard: `<site>/actions/paystack_webhook.php`.
