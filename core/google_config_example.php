<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Public steps: create a Web client, set the JavaScript origin, and set the redirect to google_callback_action.php.
 *
 * Independent thought and direction:
 * - Those steps are the ones I followed, and the ones I sent the studio.
 * - The real client id and secret stay in google_config.php.
 */

/* Copy to google_config.php and add your Google Cloud OAuth client credentials.
 *
 * 1. Open https://console.cloud.google.com/apis/credentials
 * 2. Create an OAuth client ID (Application type: Web application)
 * 3. Authorized JavaScript origins:
 *    http://localhost
 *    https://www.askphotoss.com
 *    https://askphotos.up.railway.app
 * 4. Authorized redirect URIs:
 *    http://localhost/E-commerce-Final-Project-2026/actions/google_callback_action.php
 *    https://www.askphotoss.com/actions/google_callback_action.php
 *    https://askphotos.up.railway.app/actions/google_callback_action.php
 *    (match your folder name if it differs; keep the Railway URI as the fallback)
 * 5. Paste the Client ID and Client secret below.
 */

if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', 'your_google_client_id.apps.googleusercontent.com');
    define('GOOGLE_CLIENT_SECRET', 'your_google_client_secret');
}
