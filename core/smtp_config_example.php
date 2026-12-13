<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Wrote the example: Gmail SMTP for XAMPP, and the Brevo and Resend variable names for Railway.
 *
 * Independent thought and direction:
 * - I chose Brevo because Railway blocks SMTP and I do not have a domain for Resend.
 * - The sender had to be the studio address, not mine. I verified that sender and kept the real key out of this file.
 */

/* Mail setup
 *
 * LIVE (Railway Hobby/Free): SMTP is blocked. Use Brevo (no domain) or Resend (needs domain).
 *
 * Brevo — recommended when you do NOT own a domain:
 *   1. Create an account at https://www.brevo.com
 *   2. Senders → Add Askphotoscompany@gmail.com → click the verify link in inbox
 *   3. SMTP & API → API Keys → Generate (starts with xkeysib-)
 *   4. Railway Variables:
 *        BREVO_API_KEY=xkeysib-...
 *        BREVO_FROM=AskPhotos <Askphotoscompany@gmail.com>
 *        ASK_SITE_URL=https://askphotos.up.railway.app
 *
 * Resend — only after you verify your own domain:
 *   RESEND_API_KEY=re_...
 *   RESEND_FROM=AskPhotos <hello@yourdomain.com>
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
