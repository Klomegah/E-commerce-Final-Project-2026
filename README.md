# ASK Photos

Online shop and booking site for AskPhotos, the Accra studio of Cianeh A. Kpukuyou ([@askphotos_](https://www.instagram.com/askphotos_/)). Visitors look through the work, buy prints and presets, book a service, and pay with Mobile Money or card through Paystack. The studio runs the shop, bookings, and the site from an admin area.

Live site: [www.askphotoss.com](https://www.askphotoss.com/)  
Fallback: [askphotos.up.railway.app](https://askphotos.up.railway.app/)

## Main features

- Shop prints by search and sort. A print has sizes and paper types, each with its own price. Limited editions show how many are left.
- Presets are paid downloads. After payment the file is on the customer's account.
- Wishlist for signed-in customers.
- Cart for guests too. It moves onto the account when they sign in or register.
- Checkout through Paystack. A paid print order moves through Paid, Printing, Packed, Out for delivery, and Delivered.
- Services: a fixed price can be paid now. Other work is an enquiry with a date from the studio calendar.
- Work pages: images, Behind the image, exhibitions, awards, and Narrating Our Waka (NOW).
- Prices are stored in cedis and shown in the visitor's currency.
- Register, then open the activation link before signing in. Google sign-in is optional.
- Admin: dashboard (revenue, orders to print, new enquiries), storage (a close estimate of photograph disk used and left), shop orders, service orders, prints, sizes, paper, presets, services and availability, home and about, portfolio, customers, and an activity log.

## Run it locally

PHP 8.1 or newer with the mysqli, curl, and mbstring extensions. XAMPP includes them. MySQL 8 or MariaDB 10.4+. A free Paystack account is optional, for test checkout.

**1. Get the code**

Put the project in XAMPP's `htdocs` folder, for example `/Applications/XAMPP/htdocs/E-commerce-Final-Project-2026`.

**2. Create the database**

Start MySQL and open phpMyAdmin at http://localhost/phpmyadmin. Import `database/askphotos_db.sql`.

That file drops and recreates `askphotos_db`, then loads the tables and sample prints and services. Do not import it over a database you want to keep.

From a terminal:

```bash
mysql -u root askphotos_db < database/askphotos_db.sql
```

The files named `database/migration_*.sql` are already inside `askphotos_db.sql`. You only need them for an older database.

**3. Add your settings**

Git ignores the real settings files. Copy each example and fill it in:

```bash
cp core/db_cred_example.php core/db_cred.php
cp core/paystack_config_example.php core/paystack_config.php
cp core/smtp_config_example.php core/smtp_config.php
cp core/google_config_example.php core/google_config.php
```

- `core/db_cred.php`: host, database, user, and password. XAMPP's default is user `root` with an empty password, database `askphotos_db`. MAMP uses `root` / `root` on port `8889`.
- `core/paystack_config.php`: paste test keys (`sk_test_…` and `pk_test_…`) from Paystack Dashboard, Settings, API Keys & Webhooks, and set `PAYSTACK_MODE` to `test`. `PAYSTACK_CURRENCY` is the single currency charged by the merchant account (use `GHS` for Ghana; `GHA` is the country code). The store can display converted local prices, but checkout charges in `PAYSTACK_CURRENCY` and shows that amount before payment. Without real keys the site still opens, but checkout stops at payment.
- `core/smtp_config.php`: a Gmail app password if you want activation and reset emails. Without it, the subject and link are written to `logs/mail.log`.
- `core/google_config.php`: only if you want Google sign-in. The steps are in the example file.

**4. Let the site save photos**

```bash
chmod -R 775 uploads
```

**5. Start the site**

Start Apache in XAMPP, then open http://localhost/E-commerce-Final-Project-2026.

**6. Make an admin account**

On the site, register a normal account. Open the activation link in the email, or copy it from `logs/mail.log`, then sign in once.

In phpMyAdmin, make that account an admin:

```sql
UPDATE askphotos_customers SET user_role = 1 WHERE customer_email = 'you@example.com';
```

Sign out and back in. Admin is in the header.

## Project structure

| Folder | What's in it |
| --- | --- |
| `views/` | Pages. `views/admin/` is the admin area. `views/layout/` is the shared header and footer. |
| `actions/` | Form handlers. Each checks the request, then calls a controller. |
| `controllers/` | Rules: validation, prices, stock, orders, Paystack. |
| `classes/` | Database queries, through prepared statements. |
| `core/` | Sessions, login, settings, mail, and Paystack. |
| `database/` | `askphotos_db.sql` (full database) and `migration_*.sql` (updates for an older copy). |
| `uploads/` | Photographs and print files. |
| `css/`, `js/` | Styles and storefront scripts. |
