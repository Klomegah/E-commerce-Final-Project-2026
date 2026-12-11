<?php

/* Mail setup
 *
 * LIVE (Railway Hobby/Free): SMTP is blocked. Use Resend instead.
 *   1. Create an account at https://resend.com
 *   2. API Keys → Create → copy re_...
 *   3. Railway Variables:
 *        RESEND_API_KEY=re_...
 *        RESEND_FROM=AskPhotos <onboarding@resend.dev>
 *        ASK_SITE_URL=https://askphotos.up.railway.app
 *   4. Until you verify your own domain, Resend only delivers to the email
 *      you signed up with. For real customers, verify a domain in Resend and
 *      set RESEND_FROM to e.g. AskPhotos <hello@yourdomain.com>
 *
 * LOCAL: Gmail SMTP still works via smtp_config.php (copy this file).
 * Gmail: Google Account → Security → 2-Step Verification → App passwords.
 */

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
    define('SMTP_PORT', 587);
    define('SMTP_USER', 'Askphotoscompany@gmail.com');
    define('SMTP_PASS', 'your_gmail_app_password');
    define('SMTP_FROM', 'Askphotoscompany@gmail.com');
}
