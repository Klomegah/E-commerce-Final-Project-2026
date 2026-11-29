<?php

/* Copy to google_config.php and add your Google Cloud OAuth client credentials.
 *
 * 1. Open https://console.cloud.google.com/apis/credentials
 * 2. Create an OAuth client ID (Application type: Web application)
 * 3. Authorized JavaScript origins: http://localhost
 * 4. Authorized redirect URIs:
 *    http://localhost/E-commerce-Final-Project-2026/actions/google_callback_action.php
 *    (match your folder name if it differs)
 * 5. Paste the Client ID and Client secret below.
 */

if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', 'your_google_client_id.apps.googleusercontent.com');
    define('GOOGLE_CLIENT_SECRET', 'your_google_client_secret');
}
