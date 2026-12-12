# AI Declaration

**Project:** AskPhotos, an e-commerce site for ASK Photo Print Shop
**Student:** Stephanie Klenam Klomegah
**Submission:** Task 1.4

This file is the overall declaration for the PDF. A short version of the same split will go on every page of the application, and a one-line note will go at the top of every source file.

## Overall estimate

**AI contribution: 80%**
**Completed independently: 20%**

The two figures are shares of the application, and they add up to 100%.

The source of the site was generated with AI from my specifications. That is the 80%. I did not type the classes, controllers, views, stylesheets, or scripts.

The 20% is the work I did around that code: the business decisions, the research, the design direction, the payment and mail configuration, the security requirements I brought from class, the hosting, and the testing. It is a smaller share of the files. It is the share I can account for line by line in a viva, because I decided it and I checked it.

## Basis for the estimate

I counted a file toward the AI share when the assistant wrote it and I accepted, rejected, or sent it back. I counted work toward my share when I produced the decision, the reference, the key, or the test, including where I reused a pattern I had already learned in lab or on a team project.

I am not treating “I can explain it” as the same thing as “I typed it.” Where a sensitive file follows code I already understood, I say that below. Where the file in this repository was still generated to fit AskPhotos, I say that too.

## Your contribution (the 20%)

### 1. Requirements and the client

I prepared the business plan for ASK Photo Print Shop and worked from the owner’s briefs, voice notes, and screen recordings. I turned those into build rules.

Scope decisions I made:

- The shop sells prints, presets, and services. It does not sell softcopy files.
- There are no separate “collections.” A print is a print.
- Presets stay under the shop.
- Narrating Our Waka (NOW) is the film page. It accepts video links, with YouTube as the main case.
- Uploading a work puts it on the site. There is no extra “show on portfolio” switch.
- Availability is set and booked per day, not as one time copied across many dates.
- Prices follow the customer’s country.
- Registration activates the account by email before login.
- Customers have a wishlist.
- A customer session ends after 30 minutes idle. The admin session stays signed in.
- An admin cannot place an order.

### 2. Research and references

I chose the references and rejected stacks I could not account for.

- Photographer sites I studied: Jerome Adedze, Rita Mawuena Benissan, Iyeketi, Steve McCurry, and fine-art print guides.
- Design references: a quiet documentary homepage, a physical portfolio book, and 1nri.store for country, currency, and a header that sits on the photograph.
- Stack: I stayed on HTML, CSS, and PHP because I can explain that stack. I compared Laravel, Vercel, InfinityFree, Azure, and Supabase. Vercel served the PHP site as a download. The live site is PHP and MySQL on Railway, at `https://askphotos.up.railway.app/`.

### 3. Design direction

I art-directed the pages and sent work back when it was wrong. This includes the full-bleed homepage, the blue portfolio book (two photographs per spread, click to turn), the story tree built only from stories the admin has written, the black and grey palette, the sun-and-moon theme control, type size, the hamburger menu, real social icons, and admin controls that share one size and are not cramped.

### 4. Payment, mail, and the core configuration

These are the parts I took on myself. They hold keys, and I had already done the same jobs in class. I did not want that configuration invented for me or left in a chat.

I learned the pattern in two places:

- **Team project (CrownCare).** My teammates configured Paystack and mail. I read that code, saw what it was doing, and reused the pattern: a secret file that is not committed, a public example file with placeholders, and a client that talks to Paystack with the secret key only.
- **My lab (`shoppn`).** I had already wired `paystack_cred.php`, `mail_config.php`, and a checkout. Paystack’s hosted page takes the card. The site only initialises a transaction and verifies the reference. Amounts are in the smallest currency unit.

What I configured myself, on this machine and on Railway. These files are listed in `.gitignore` and are not in the public repository:

- `core/paystack_config.php` (Paystack keys and currency)
- `core/smtp_config.php` (local Gmail SMTP)
- `core/google_config.php` (Google sign-in client id and secret)
- `core/db_cred.php` (database credentials)

The example files in the repository (`paystack_config_example.php`, `smtp_config_example.php`, `google_config_example.php`, `db_cred_example.php`) show the shape only. The real values stay with me.

How each sensitive area maps onto this repository:

- **Paystack.** `core/paystack.php` follows the CrownCare and lab client: initialise, verify, and refund through `https://api.paystack.co`. Card and mobile-money details are collected on Paystack’s page and never touch this site. I adapted that flow for this shop (GHS and the other currencies the country selector uses). I can walk through initialise and verify because I had already used them.
- **Mail.** Locally I use Gmail SMTP, which I configured. Railway blocks outbound SMTP, so I opened a Brevo account, verified the studio sender, and set `BREVO_API_KEY` and `BREVO_FROM` on the host. `core/mailer.php` sends through that setup (Brevo on the live site, SMTP locally). The provider, the sender address, and the keys are mine. The sending functions were written with AI assistance so they would run on a host that blocks SMTP.
- **Checkout.** The rules are mine, and they match the lab checkout I had already built: delivery details, guest or signed-in customer, country because the price depends on it, Paystack as the payment step, and no purchase by an admin. `views/checkout.php` and `actions/checkout_action.php` are the pages that carry those rules in this project. They were generated to match the rest of the shop. I checked them against the flow I already knew.
- **Bootstrap.** `core/core.php` is the file every page loads. I required the local-versus-live base URL, Accra time, hidden errors on the live site, the 30-minute customer timeout, and the long admin session. The file itself was generated with the rest of the core.

### 5. Information security, from class

I specified these because we were covering them in Information Security, and I tested them after they were in the site:

- Security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`) in `core/security.php`
- Rate limiting on sensitive actions
- CSRF on forms
- Idle timeout for customers, and a session that does not drop the admin
- Account activation before login, with a captcha
- Errors displayed on localhost and written to the log on the live site
- Payment verified with Paystack before an order is treated as paid

The implementation of those controls was AI-assisted. The requirement, and the check that they actually behave, was mine.

### 6. Hosting, repository, and testing

- I ran the site on XAMPP, then moved it to Railway after Render did not keep the upload folder.
- I created the Google OAuth client and fixed the “invalid request” block by matching the redirect URI.
- I required uploaded photographs to survive a restart, and I checked the live database when images disappeared.
- I kept local seed data, old planning notes, and local tooling out of the public GitHub repository, and I pushed the commits myself.
- I tested on localhost and on `https://askphotos.up.railway.app/`, and I sent back concrete failures: availability not shown to the customer, cover images missing, service text not saving, delete doing nothing, the admin being signed out, arrows missing in one theme, the booking page breaking on a narrow screen, and activation mail not arriving.

## AI-assisted sections (the 80%)

The assistant wrote the application source from the instructions above. That covers:

- PHP classes, controllers, and actions for prints, presets, cart, wishlist, orders, bookings, portfolio, Behind the Image, NOW, credits, exhibitions, awards, customers, and admin
- The public and admin views, layout, and CSS
- JavaScript for the portfolio, theme, and forms
- The database schema and migrations as they stand in the repository
- Deployment files (Docker and host settings)
- Later edits to payment, mail, checkout, and security so those files match AskPhotos rather than the earlier lab or team project verbatim

I used AI because the shop is large for the time I had, and because I could review behaviour in the browser faster than I could type every file. The implication is that the code is only mine to submit if I can say what each part is for. This declaration is that account. I do not treat generated code as work I typed.

## What this declaration does not claim

- I do not claim that I wrote the shop’s source code.
- I do not claim that `views/checkout.php`, `core/mailer.php`, or `core/core.php` were typed by me from a blank file. I claim the rules, the keys, and the earlier lab and team-project versions I understood and required here.
- I do not claim the 20% is 20% of the lines. It is 20% of the project: direction, research, configuration, security requirements, deployment, and acceptance testing.
