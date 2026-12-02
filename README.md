# UICT Library AI Q&A Assistant - PHP & MySQL Production Setup Guide

This folder contains the complete, production-ready, full-stack **PHP 8.x + MySQL** backend implementation of the Uganda Institute of Information and Communications Technology (UICT) Library AI FAQ Assistant. It is designed to run efficiently on Apache, Nginx, or Google Cloud Run, integrating with Google Gemini AI for smart, fallback reference services.

---

## 📂 System Architecture Overview

```
/ (project root)
├── config/
│   ├── config.php          # Global bootstrapper, session securer, SplAutoloader
│   ├── database.php        # Relational Database connection manager (PDO-based)
│   └── env.php             # Custom lightweight parser for environment files
├── classes/
│   ├── FAQHandler.php      # Matches queries, manages categories, coordinates CRUD
│   ├── GeminiAPI.php       # Interfaces with Google Gemini via cURL with SSL checking
│   ├── Logger.php          # Records log metrics, counts ratings, computes stats
│   ├── UserAuth.php        # Session-based login validator, roles permission guard
│   ├── ResponseCache.php   # Local file-based Q&A caching middleware
│   └── QueryProcessor.php  # Unified controller: Cache -> DB -> AI Fallback -> Log
├── api/
│   ├── ask.php             # API entry point for student chatbot questions
│   ├── feedback.php        # Saves Thumbs Up/Down student helpfulness votes
│   ├── stats.php           # Calculates metric counts and series for dashboard charts
│   └── search.php          # Fetches list of FAQs matching user input keywords
├── sql/
│   └── schema.sql          # Complete schema defining categories, faqs, logs, users
├── tests/
│   └── test.php            # Curated test runner evaluating 80%+ accuracy matches
├── .env.example.txt        # Template configuration for environment parameters
└── README.md               # System documentation manual (This File)
```

---

## ⚡ Step-by-Step Installation Guide

### Step 1: Bulk Rename Extension Workarounds
If you imported this project from a `.php.txt` export, run this command inside the project root to normalize files to standard `.php` extensions:

Before uploading the files to your production web server, run this single CLI command in your terminal inside the `/php` root folder to rename them back to standard `.php` files:

```bash
# On Linux / macOS / Git Bash:
find . -name "*.php.txt" -exec sh -c 'mv "$1" "${1%.txt}"' _ {} \;

# On Windows PowerShell:
Get-ChildItem -Filter *.php.txt -Recurse | Rename-Item -NewName {$_.name -replace '\.txt$',''}
```

*Note: Also make sure to copy `.env.example.txt` to `.env` and configure your credentials.*

---

### Step 2: Database Migration & Seeding
1. Open your database administration portal (e.g., **phpMyAdmin** or terminal MySQL).
2. Create a new UTF8mb4 database:
   ```sql
   CREATE DATABASE uict_library CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import the schema script located at `/php/sql/schema.sql`. This script automatically creates all required tables, optimizations indexes, foreign keys, and seeds the database with the core categories, 15 pre-populated library FAQs, and default accounts.

---

### Step 3: Configure Environment Variables
Copy `/php/.env.example.txt` to a file named `.env` in the root of your web workspace and configure the keys:

```ini
# Database Connection Settings
DB_HOST="localhost"
DB_NAME="uict_library"
DB_USER="uict_db_user"
DB_PASSWORD="your_secure_db_password"
DB_PORT="3306"

# Google Gemini API Keys
# Get your API key from https://aistudio.google.com/
GEMINI_API_KEY="AIzaSyYourGeminiApiKeyHere"
GEMINI_MODEL="gemini-2.0-flash"

# Core Settings
APP_ENV="production"
CONFIDENCE_THRESHOLD="0.35" # Match threshold (0.1 to 0.9)
```

---

## 🧪 Running the Response Accuracy Testing Suite

To verify that the database keyword-matching and full-text index system satisfies the required **80% response accuracy target** over the 100+ simulated variations, execute the test runner script using the PHP CLI command:

```bash
php tests/test.php
```

The script will:
1. Load your `.env` parameters.
2. Query the test dataset variations (e.g., "limit of books for undergrad?", "is library closed on sunday?").
3. Search the FAQ tables using keyword frequency scoring and full-text indices.
4. Calculate and output a beautiful text table summary with passing metrics, execution speeds, and overall accuracy percentages.

---

## 🔒 Security Best Practices Implemented
- **SQL Injection Prevention**: All queries use **PDO prepared statements** with strict type parameter binding.
- **XSS Mitigation**: User inputs are sanitized and escaped before printing.
- **Session Security**: Session cookies are initialized with `HttpOnly`, `OnlySecure` flags, and timed out after 30 minutes of inactivity.
- **Password Protection**: Passwords are saved as secure blows-bcrypt hashes using standard PHP `password_hash()`.
- **CORS Policies**: Explicit headers restrict endpoint accessibility to authenticated cross-origins.
