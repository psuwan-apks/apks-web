<?php
// ============================================================
//  APP CONFIGURATION
//  Edit ONLY this file when cloning this application.
//  All other files are generic and should not be modified.
// ============================================================

// --- Application Identity ---
// Must match the 'name' field of the OAuth client registered in apks-users.
define('APP_NAME',     'apks-web');

// --- Timezone & Language ---
define('APP_TIMEZONE', 'Asia/Bangkok');   // PHP timezone string
define('APP_LANG',     'th');             // Default language code: 'th' or 'en'

// --- OAuth Credentials ---
// Obtain these from the Identity Provider (apks-users) admin panel.
define('OAUTH_CLIENT_ID',     'client_Sj9qFMF2HCzw2DMb');
define('OAUTH_CLIENT_SECRET', 'secret_xclpZSBy4uEIa678KC5Vi9yElbibgxet');
// Full URL to the apks-users public_html directory (trailing slash optional).
define('OAUTH_PROVIDER_URL',  'http://localhost/htdocs/app-web-1/apks-users/public_html/');

// --- Database ---
// Shared central MySQL database managed by apks-users.
define('APP_DB_HOST', 'localhost');
define('APP_DB_PORT', 3306);
define('APP_DB_NAME', 'db4apks_webapp');
define('APP_DB_USER', 'root');
define('APP_DB_PASS', '@dmin1234S');
define('APP_DB_CHAR', 'utf8mb4');
