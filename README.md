# APKS Web Application

**APKS Web Application** is a modern, lightweight PHP web application built on a custom Model-View-Controller (MVC) architecture. It features Role-Based Access Control (RBAC), Central OAuth2 Single Sign-On (SSO) client integration, an interactive visual navigation menu manager, an integrated Schedule-X calendar system, localized dual-language support (English/Thai), and Thai-compatible PDF generation via TCPDF.

---

## 🛠️ Technology Stack

- **Backend Core**: PHP 7.4+ (Clean MVC Pattern & Custom Front Controller Routing)
- **Authentication & SSO**: Central OAuth2 Authorization Server Client & Session-Based Local Authentication
- **Access Control**: Role-Based Access Control (RBAC) matrix with dynamic route scanner (`app/model/roles.json`)
- **Database & Data Store**: PDO MySQL Utility Wrappers & File-based JSON data stores (`users.json`, `roles.json`, `sidebar.json`, `calendar-events.json`)
- **Frontend Framework**: Bootstrap 5.3.8, FontAwesome (Pro/Thin variant icons), & Custom Dark/Light Glassmorphic CSS
- **Interactive Scripts**: jQuery 4.0.0, Popper.js, and SortableJS
- **Calendar Engine**: Schedule-X Calendar v4.6.0 (Preact & core signals bundle with Thai localization)
- **PDF Generation**: TCPDF with pre-compiled UTF-8 Thai Sarabun font (`THSarabunPSK`) & template header generator

---

## 📁 Directory Structure

```text
apks-web/
├── app/                        # Protected Application Logic & Architecture
│   ├── config/                 # Configuration & Path Constants Mapping
│   │   ├── app.config.php      # ⭐ CLONE TARGET — All per-deployment settings (OAuth, DB, App Identity)
│   │   ├── config.php          # MVC Bootstrap Loader (reads app.config.php, maps paths)
│   │   └── index.html          # Directory Security Index
│   ├── data/                   # JSON Data Stores
│   │   └── calendar-events.json # Persisted Calendar Event Records
│   ├── lang/                   # Localization Translation Dictionaries
│   │   ├── en.php              # English Translation Dictionary
│   │   ├── th.php              # Thai Translation Dictionary
│   │   └── index.html          # Directory Security Index
│   ├── lib/                    # External Libraries & Helper Utilities
│   │   ├── fpdf19/             # FPDF Core Library (Alternative/Legacy)
│   │   ├── tcpdf/              # TCPDF Core Library & Thai Font Support
│   │   ├── functions.php       # Core Utilities (UUID v4, token generation, log_event)
│   │   ├── functions-datetime.php # Gregorian (AD) <=> Buddhist Era (BE) Date Helpers
│   │   ├── functions-lang.php  # Translation Dictionary Manager & Key Resolver
│   │   ├── functions-mysql.php # PDO MySQL Utility Wrappers & Prepared Queries
│   │   └── index.html          # Directory Security Index
│   ├── logs/                   # System Operation Logs
│   │   └── *.log               # Daily JSON-Formatted Operational Logs
│   ├── menu/                   # Navigation Menu Definitions
│   │   ├── sidebar.json        # Dynamic Navigation Sidebar Structure & Matching Rules
│   │   └── index.html          # Directory Security Index
│   ├── model/                  # Application Controllers, Models & Business Logic
│   │   ├── calendar.php        # Calendar Event Data Handling
│   │   ├── guest.php           # Public Guest Page Controller
│   │   ├── roles.php           # Role-Based Access Control (RBAC) Logic & Actions Scanner
│   │   ├── roles.json          # RBAC Definitions & Permissions Schema
│   │   ├── user.php            # Authentication, User Model & OAuth2 SSO Callback Handler
│   │   ├── users.php           # User Management Logic & Provider Sync API Handler
│   │   ├── users.json          # Local Account Credentials Fallback Store (Hashed)
│   │   └── index.html          # Directory Security Index
│   ├── pdf/                    # PDF Templating Assets
│   │   ├── temp-header.php     # Custom TCPDF Header Layout Generator
│   │   └── index.html          # Directory Security Index
│   └── view/                   # View Templates & Layout Components
│       ├── user/               # User Authentication Views
│       │   ├── user-login.php  # Sign-In View (Local Credentials & Central SSO Button)
│       │   └── user-register.php # Account Registration View
│       ├── 404.php             # Page Not Found Layout View
│       ├── calendar.php        # Schedule-X Interactive Calendar Interface
│       ├── layout.php          # Main Application Dashboard Frame Layout Wrapper
│       ├── menu-footer.php     # Dashboard Footer Component
│       ├── menu-navbar.php     # Top Navigation Bar & Action Controls
│       ├── menu-sidebar.php    # Dynamic Sidebar Component View
│       ├── page-dashboard.php  # Dashboard Content View
│       ├── roles.php           # Role & Permission Management Table View
│       └── users.php           # User Account Management Table View
├── public_html/                # Web Server Document Root (Public Entry Points)
│   ├── ex-genpdf.php           # Thai Script PDF Generation Demonstration Script
│   ├── index copy.php          # Routing Logic Backup
│   ├── index.php               # Front Controller, Interceptor & Request Router
│   ├── info.php                # Server Environment Diagnostics Script
│   ├── logout.php              # Session Destruction & Sign-Out Handler
│   ├── menu-manager.php        # Visual Drag-and-Drop Sidebar Menu Designer (Dev Tool)
│   └── process.php             # Asynchronous AJAX Process Controller
├── LICENSE                     # Apache-2.0 Open Source License
├── OAUTH_DOCUMENTATION.md      # APKS Central OAuth2 Identity Provider Specifications
└── README.md                   # Application Documentation
```

---

## ✨ Key Features & Architecture

### 1. Custom MVC Front Controller Router
All application traffic routes through `public_html/index.php`.
- Accepts clean parameter query structure: `?page=<page_id>&action=<action_id>`.
- Dynamically executes matching controllers/models in `app/model/<page_id>.php` and renders corresponding views in `app/view/<page_id>.php`.
- Views are injected into the responsive dashboard frame wrapper `app/view/layout.php` (with support for layout bypassing when rendering raw content like standalone PDFs).

### 2. Central OAuth2 SSO Client Integration
APKS Web Application acts as a client connected to the **APKS Central OAuth2 Identity Provider (IdP)**.
- **SSO Authentication**: Supports standard Authorization Code Grant flow (`?page=user&action=oauth-login`).
- **CSRF Defense**: Generates and validates cryptographic `state` tokens in `$_SESSION['oauth_state']`.
- **Automatic Client Synchronization**: Syncs local redirect URIs with the Central Identity Provider via `User::sync_oauth_client_redirect()`.
- **Token & Profile Exchange**: Exchanges codes for Bearer Access Tokens via `/oauth-token.php` and retrieves user profile resources via `/oauth-userinfo.php`.
- *For details on the central OAuth server architecture, see [OAUTH_DOCUMENTATION.md](file:///c:/Users/psuwa/OneDrive/Desktop/_dir4dev/app-web/apks-web/OAUTH_DOCUMENTATION.md).*

### 3. Role-Based Access Control (RBAC)
- Dynamic permissions management configured in `app/model/roles.json`.
- Automatic action scanner (`scan_model_actions()`) discovers available `page:action` endpoints across controller files.
- Administrator interface at `?page=roles` allows viewing, creating, and modifying system roles and assigning granular resource privileges.

### 4. Dynamic & Visual Sidebar Menu Manager
- **Rule-Based Navigation**: Sidebar hierarchy loaded from `app/menu/sidebar.json`. Menu item active states are evaluated against dynamic route rules (`exact_page`, `in_pages`, `exact_page_action`, or `uri_match`).
- **Visual Designer Tool**: Developers can manage menu layouts directly at `public_html/menu-manager.php` using a **SortableJS** powered drag-and-drop hierarchy designer.
- **Automatic Backup**: Saving changes in the menu manager creates an automated backup file (`app/menu/sidebar.json.bak`).

### 5. Schedule-X Calendar System
- View at `?page=calendar` integrates the **Schedule-X** Preact calendar core.
- Supported Views: Month Grid, Week, Day, and Month Agenda.
- Full localization matching Thai language settings (`th-TH`).
- Theme styled for high-contrast dark and modern dashboard aesthetics.

### 6. Localization & Translation Engine
- Instant session-based dual-language switching (`th` / `en`).
- Dictionary strings managed via `app/lang/en.php` and `app/lang/th.php`.
- AJAX language switching handled seamlessly via `public_html/process.php?CMD2PROCESS=LANGUAGE_SET`.

### 7. Thai PDF Generation (TCPDF Integration)
- Includes TCPDF with pre-compiled UTF-8 support for the **THSarabunPSK** national Thai font.
- Features custom header layout generator in `app/pdf/temp-header.php`.
- Solves Thai character, tone mark, and vowel alignment issues natively without requiring CP874 conversion.
- Demonstration available at `public_html/ex-genpdf.php`.

### 8. Core Utilities & Helper Suite
- **`apksDATEBE` (`app/lib/functions-datetime.php`)**: Gregorian calendar (AD) to Thai Buddhist Era (BE) converter with full and short month name formatters.
- **`db_connected` (`app/lib/functions-mysql.php`)**: Secure PDO MySQL connection handler with strict exception handling and statement helper methods like `insertRecord`.
- **System Event Logging (`app/lib/functions.php`)**: Event logging engine (`log_event()`) saving structured JSON logs under `app/logs/`.

---

## 🚀 Setup & Configuration

### Prerequisites
- **PHP**: 7.4 or higher with PDO MySQL extensions enabled
- **Web Server**: Apache, Nginx, or PHP Built-in Web Server
- **Write Permissions**: Required for:
  - `app/logs/` (Event logging)
  - `app/menu/` (Sidebar configuration updates)
  - `app/model/` (Local credentials and roles storage)
  - `app/data/` (Calendar event records)

### Installation & Server Setup
1. **Configure Document Root**: Set your web server document root to point to the `public_html/` folder.
   - *Using PHP Built-in Server*: Navigate to the repository root directory and run:
     ```bash
     php -S localhost:8000 -t public_html
     ```
2. **Edit the single configuration file** — `app/config/app.config.php`:
   This is the **only file** you need to modify to configure the application:
   ```php
   // --- Application Identity ---
   define('APP_NAME',     'apks-web');        // Must match OAuth client 'name' in apks-users

   // --- Timezone & Language ---
   define('APP_TIMEZONE', 'Asia/Bangkok');    // PHP timezone string
   define('APP_LANG',     'th');              // Default language: 'th' or 'en'

   // --- OAuth Credentials (from apks-users admin panel) ---
   define('OAUTH_CLIENT_ID',     'client_xxxxxxxxxxxxxxxx');
   define('OAUTH_CLIENT_SECRET', 'secret_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
   define('OAUTH_PROVIDER_URL',  'http://your-server/apks-users/public_html/');

   // --- Database ---
   define('APP_DB_HOST', 'localhost');
   define('APP_DB_PORT', 3306);
   define('APP_DB_NAME', 'your_database');
   define('APP_DB_USER', 'your_db_user');
   define('APP_DB_PASS', 'your_db_password');
   define('APP_DB_CHAR', 'utf8mb4');
   ```

---

## 🔁 Cloning as a New Application

This project is designed as a **mother template**. Cloning it to create a new child application requires changing only **one file**.

### Steps

```bash
# 1. Clone the repository
git clone <repo-url> my-new-app

# 2. Edit the single config file
nano my-new-app/app/config/app.config.php
```

Then fill in:

| Setting | Constant | Description |
|---------|----------|-------------|
| App name | `APP_NAME` | Must match `name` field of OAuth client in apks-users |
| Timezone | `APP_TIMEZONE` | Any valid PHP timezone string |
| Language | `APP_LANG` | `'th'` (Thai) or `'en'` (English) |
| OAuth Client ID | `OAUTH_CLIENT_ID` | From apks-users admin panel |
| OAuth Secret | `OAUTH_CLIENT_SECRET` | From apks-users admin panel |
| Provider URL | `OAUTH_PROVIDER_URL` | Base URL of apks-users `public_html/` |
| DB credentials | `APP_DB_*` | MySQL connection details |

```bash
# 3. Register the new app in apks-users
#    Add a row to tbl4users_oauth_clients:
#    - client_id     → value of OAUTH_CLIENT_ID
#    - client_secret → value of OAUTH_CLIENT_SECRET
#    - name          → value of APP_NAME
#    - redirect_uri  → http://your-server/my-new-app/public_html/index.php

# 4. Deploy — done!
```

> **No other files need to be modified.** All application code is fully generic and reads exclusively from `app.config.php`.

### 🔗 Quick Access Points

| Route / Endpoint | Description | Access Level |
| :--- | :--- | :--- |
| `http://localhost:8000/` | Main Application Dashboard | Public / Guest / User |
| `http://localhost:8000/index.php?page=user&action=user-login` | Sign-in (Local + Central OAuth SSO) | Public |
| `http://localhost:8000/index.php?page=users` | User Account Management | Administrator |
| `http://localhost:8000/index.php?page=roles` | RBAC Role & Permission Management | Administrator |
| `http://localhost:8000/index.php?page=calendar` | Schedule-X Interactive Calendar | Authenticated User |
| `http://localhost:8000/menu-manager.php` | Drag-and-Drop Sidebar Designer | Developer / Admin |
| `http://localhost:8000/ex-genpdf.php` | Thai PDF Generation Demo | Public / Developer |

---

## 📜 License

This project is licensed under the Apache-2.0 License. See the [LICENSE](file:///c:/Users/psuwa/OneDrive/Desktop/_dir4dev/app-web/apks-web/LICENSE) file for details.
