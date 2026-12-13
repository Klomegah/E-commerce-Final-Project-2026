# ASK Photos

Online shop and booking site for AskPhotos, the Accra studio of Sianeh A. Kpukuyou ([@askphotos_](https://www.instagram.com/askphotos_/)). Visitors look through the work, buy prints and presets, book a service, and pay with Mobile Money or card through Paystack. The studio runs the shop, bookings, and the site from an admin area.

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
- Admin: dashboard (revenue, orders to print, new enquiries), shop orders, service orders, prints, sizes, paper, presets, services and availability, home and about, portfolio, customers, and an activity log.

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
- `core/paystack_config.php`: paste test keys (`sk_test_…` and `pk_test_…`) from Paystack Dashboard, Settings, API Keys & Webhooks, and set `PAYSTACK_MODE` to `test`. Without real keys the site still opens, but checkout stops at payment.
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

**7. Try a test payment**

With Paystack test keys in `core/paystack_config.php`, add a print to the cart and check out. Pay with a Paystack test card or test Mobile Money number. The order comes back as Paid. In Admin, Shop orders, move it through Printing, Packed, Out for delivery, and Delivered.

Paystack cannot call localhost, so the webhook does not arrive. The site still confirms the payment when the customer returns.

## Keep preset downloads on Railway

Railway's container filesystem is temporary. To keep uploaded preset files across deploys, attach a Railway volume mounted at `/data`, then set the service variable `ASK_DOWNLOAD_DIR` to `/data/downloads`. The container creates that directory and grants Apache access at startup. Existing preset files are not copied to the volume: re-upload them from Admin after setting it up.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| The store will not open, or the page is blank | MySQL is not running, or `core/db_cred.php` has the wrong login. |
| Cannot sign in after registering | The account is not activated. Use the link in the email or in `logs/mail.log`. |
| A photo will not upload | `uploads/` is not writable. |
| A paid preset download returns 404 on Railway | Attach a persistent volume at `/data`, set `ASK_DOWNLOAD_DIR=/data/downloads`, and re-upload the preset file in Admin. |
| Payment will not start | Check the Paystack test keys and `PAYSTACK_MODE` in `core/paystack_config.php`. |
| No activation or reset email | Check `core/smtp_config.php`. The same message is in `logs/mail.log`. |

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
