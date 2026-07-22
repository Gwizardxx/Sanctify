# Sanctify — Implementation Walkthrough

## What Was Built

A complete secure PHP/MySQL web application with **16 files** across 4 layers:

```
sanctify/
├── assets/css/style.css          # Design system (720+ lines)
├── config/
│   ├── database.php              # PDO connection
│   └── app.php                   # Session config
├── includes/
│   ├── auth.php                  # Session guard
│   ├── header.php                # Sidebar + top bar
│   ├── footer.php                # Footer + JS
│   └── helpers.php               # Utility functions
├── register.php                  # Registration
├── login.php                     # Authentication
├── logout.php                    # Session destruction
├── dashboard.php                 # Welcome + stats
├── profile.php                   # User details
├── contact.php                   # Contact form
├── submissions.php               # Submissions table
├── info-hub.php                  # Settings + system info
└── database.sql                  # Schema + sample data
```

---

## Architecture

### Database (MySQL)
| Table | Columns | Purpose |
|---|---|---|
| `users` | id, username (UNIQUE), email (UNIQUE), password (bcrypt), display_name, bio, created_at | User accounts |
| `contact_submissions` | id, user_id (FK), name, email, subject, message, submitted_at | Contact messages |

### Security Implementation

| Threat | Implementation |
|---|---|
| **SQL Injection** | PDO prepared statements with bound parameters on every query |
| **XSS** | `htmlspecialchars(ENT_QUOTES, 'UTF-8')` via `sanitize_output()` on all output |
| **CSRF** | Token generation, hidden field injection, and verification on all forms |
| **Session Fixation** | `session_regenerate_id(true)` on login |
| **Password Exposure** | `password_hash(PASSWORD_BCRYPT)` + `password_verify()` |
| **Session Hijacking** | HTTP-only cookies, SameSite=Strict, session_unset + session_destroy on logout |

### Page Flow

```mermaid
graph LR
    A["register.php"] -->|"Success"| B["login.php"]
    B -->|"Authenticated"| C["dashboard.php"]
    C --> D["profile.php"]
    C --> E["contact.php"]
    C --> F["submissions.php"]
    C --> G["info-hub.php"]
    C -->|"Logout"| B
    E -->|"Submit"| F
    D -->|"Edit Profile"| G
```

---

## Setup Instructions

### 1. Import the Database

```sql
-- In MySQL command line or phpMyAdmin:
source /path/to/Sanctify/database.sql
```

Or import [database.sql](file:///c:/Users/USER/OneDrive/Desktop/Sanctify/database.sql) via phpMyAdmin.

### 2. Configure Database Credentials

Edit [config/database.php](file:///c:/Users/USER/OneDrive/Desktop/Sanctify/config/database.php) if your credentials differ from the defaults:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sanctify_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 3. Start the PHP Server

```bash
cd Sanctify
php -S localhost:8000
```

Then open **http://localhost:8000/register.php** to create an account, or **http://localhost:8000/login.php** to log in.

### Sample Users (from database.sql)

| Email | Password |
|---|---|
| john.doe@example.com | Password123 |
| jane.smith@example.com | SecurePass456 |

> [!NOTE]
> The sample passwords above were hashed with bcrypt. They may need to be re-hashed if you re-insert them. Register a new user to test with a known password.

---

## Key Design Decisions

1. **PDO over MySQLi** — Cleaner API, named parameters, and database-agnostic
2. **Static `$pdo` variable** — Singleton connection pattern prevents multiple connections per request
3. **Flash messages** — Stored in `$_SESSION['flash']` and cleared after display, enabling post-redirect-get pattern
4. **CSRF tokens regenerated after use** — Prevents token reuse attacks
5. **Separated config files** — `database.php` and `app.php` are independent concerns
6. **Pre-filled contact form** — Name and email auto-populated from user's profile for better UX
7. **Dark glassmorphism design** — Modern premium UI with Inter font, gradient accents, and micro-animations
