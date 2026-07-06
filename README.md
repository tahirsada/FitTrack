# FitTrack — Personal Fitness Tracker

A **single-user, locally-hosted** fitness tracker built with PHP + SQLite + Vanilla JS.
No login, no build step, no external database. Track workouts, diet, weight, body
measurements, hydration, supplements and goals — with an AI coach powered by
**Claude or OpenAI**, rich Chart.js analytics, full data backup/restore, and an
installable PWA experience.

> **v2.0** — now folder-portable (works in any directory), provider-agnostic AI
> (Anthropic Claude **or** OpenAI), custom macro targets, one-file JSON backups,
> and offline/installable support. See [What's new in v2](#-whats-new-in-v20).

---

## 🚀 Quick Start

### Option A — MAMP / Apache

1. **Copy the project** into your web root, in **any folder** you like:
   ```
   /Applications/MAMP/htdocs/FitTrack/
   ```
   The app auto-detects its base path, so `/FitTrack/`, `/gym/`, a sub-folder, or
   the document root all work with **zero configuration**.

2. **Start MAMP** (Apache + PHP).

3. **Open in browser:**
   ```
   http://localhost:8888/FitTrack/
   ```
   > If MAMP uses port 80: `http://localhost/FitTrack/`

### Option B — PHP built-in server (no MAMP)

```bash
cd /path/to/FitTrack
php -S localhost:8000
```
Then open `http://localhost:8000/`

### First run

- The SQLite database (`data/tracker.db`) and all tables are created
  **automatically** — no manual setup.
- Go to **Profile & Settings** and enter your name, age, gender, height, weight,
  activity level and goal. This auto-calculates your **BMR**, **TDEE** and
  **daily calorie + macro targets**.

---

## ✨ What's new in v2.0

| Upgrade | Details |
|---|---|
| 🔌 **Folder-portable** | Auto-detected base path (`base_url()` + `window.FT_BASE`). No more hardcoded `/gym/` paths — deploy to any folder or host unchanged. |
| 🤖 **Claude + OpenAI** | The AI Coach is now provider-agnostic. Use **Anthropic Claude** (default model `claude-opus-4-8`) or **OpenAI**, selectable in `config.php`. |
| 🥗 **Custom macro targets** | Set your own carb & fat targets (or leave on auto — 45%/25% of calories). Diet progress bars now use *your* numbers. |
| 💾 **Backup & restore** | One-click JSON export of all data, and restore from a backup file — from **Profile → Data & Backup**. |
| 📱 **Installable PWA** | Web app manifest + service worker → installable to your home screen / desktop, with an offline app shell. |
| 🛡️ **Hardened APIs** | Strict `YYYY-MM-DD` date validation on every endpoint; full CRUD (incl. **edit/PUT**) for measurements, supplements and notes; clearer client-side error messages. |
| 🧱 **Schema migrations** | New columns are added to existing databases automatically and idempotently. |
| 🔐 **Safer defaults** | `.gitignore` excludes `data/` and `config.php`; a `config.example.php` template is committed instead. |

---

## 🤖 AI Coach Setup

The AI Coach works in **two modes**:

### Mode 1 — Manual (default, no cost)
Works out of the box. Type a prompt, then write/save your own plan in the editor.
The whole app works without any API key.

### Mode 2 — AI-powered (Claude or OpenAI)
Open `config.php` and add **one** key. The coach reads your real profile, recent
workouts, meals and weight before responding.

**Anthropic Claude (recommended):**
```php
define('ANTHROPIC_API_KEY', 'sk-ant-...');   // https://console.anthropic.com/settings/keys
define('ANTHROPIC_MODEL', 'claude-opus-4-8'); // or 'claude-haiku-4-5' for speed/cost
```

**OpenAI:**
```php
define('OPENAI_API_KEY', 'sk-...');           // https://platform.openai.com/api-keys
define('OPENAI_MODEL', 'gpt-4o-mini');
```

**Choosing a provider** with `AI_PROVIDER`:
| Value | Behavior |
|---|---|
| `'auto'` *(default)* | Use Anthropic if its key is set, else OpenAI, else manual mode |
| `'anthropic'` | Force Claude |
| `'openai'` | Force OpenAI |

> **Privacy:** Your data stays local. It's only sent to the chosen provider when
> you click **Ask AI Coach**. Both providers are called over plain `curl` — there
> are **no Composer/SDK dependencies** and no build step.

---

## 🧮 Calorie & Macro Engine

| Formula | Detail |
|---|---|
| **BMR** | Mifflin–St Jeor: `10×W + 6.25×H − 5×A + 5` (male) / `−161` (female) |
| **TDEE** | `BMR × activity factor` (1.2 – 1.9) |
| **Calorie target** | Fat Loss: `TDEE − 500` · Muscle Gain: `TDEE + 300` · Maintenance: `TDEE` |
| **Protein target** | Manual, or auto at `2g × bodyweight(kg)` |
| **Carb / Fat targets** | Manual, or auto at 45% / 25% of calories (`/4` and `/9` kcal per gram) |
| **Workout burn** | `MET × weight_kg × (duration_min / 60)` |

---

## 📁 Folder Structure

```
FitTrack/
├── index.php             Dashboard (home)
├── config.php            ← Edit this: API keys + settings (git-ignored)
├── config.example.php    Committable template for config.php
├── db.php                DB connection, table creation, migrations, helpers
├── today.php             Log today's progress (master form)
├── workouts.php          Workout history + stats
├── diet.php              Diet tracker
├── weight.php            Weight + measurements
├── goals.php             Goal setting + tracking
├── analytics.php         Weekly/monthly analytics
├── ai_coach.php          AI Fitness Coach (Claude / OpenAI / manual)
├── profile.php           Profile, macro targets, data backup/restore
│
├── manifest.webmanifest  PWA manifest (installable app)
├── service-worker.js     PWA offline app-shell cache
│
├── api/                  PHP JSON endpoints (called via fetch())
│   ├── dashboard.php  diet.php      weight.php     measurements.php
│   ├── water.php      supplements.php  goals.php   analytics.php
│   ├── workouts.php   notes.php     profile.php    ai_coach.php
│   ├── saved_plans.php
│   ├── export.php        ← full JSON backup (download)
│   └── import.php        ← restore from a backup
│
├── assets/
│   ├── css/style.css     Design system + dark/light mode
│   ├── js/               Page-specific JavaScript
│   └── icons/            PWA app icons (192 / 512)
│
├── includes/
│   └── layout.php        Shared sidebar + header (+ base path / PWA wiring)
│
└── data/
    └── tracker.db        ← SQLite database (auto-created, git-ignored)
```

---

## 🗄️ Database

SQLite file at `data/tracker.db`. **All tables** are created automatically on
first run, and new columns are added to existing databases via idempotent
migrations (`migrate_schema()`):

`profile`, `workouts`, `meal_logs`, `weight_logs`, `body_measurements`,
`water_logs`, `supplements`, `goals`, `progress_notes`, `saved_plans`

**Backup options:**
- **In-app:** Profile → *Data & Backup* → **Export Backup** (portable JSON), and
  **Restore from Backup** to import it.
- **Manual:** copy `data/tracker.db` anywhere.

---

## 🔌 API Reference (JSON)

All endpoints live under `api/` and use **PDO prepared statements**. Dates are
validated to strict `YYYY-MM-DD` (invalid dates fall back to today).

| Endpoint | Methods |
|---|---|
| `dashboard.php` | GET |
| `profile.php` | GET, POST |
| `workouts.php` | GET, POST, PUT, DELETE |
| `diet.php` | GET, POST, PUT, DELETE |
| `weight.php` | GET, POST, DELETE |
| `measurements.php` | GET, POST, **PUT**, DELETE |
| `water.php` | GET, POST, DELETE |
| `supplements.php` | GET, POST, **PUT**, DELETE |
| `goals.php` | GET, POST, PUT, DELETE |
| `notes.php` | GET, POST, **PUT**, DELETE |
| `analytics.php` | GET (`?period=weekly|monthly`) |
| `saved_plans.php` | GET, POST, DELETE |
| `ai_coach.php` | POST |
| `export.php` | GET (downloads a JSON backup) |
| `import.php` | POST (restores from a backup) |

---

## 🎨 UI Features

- **Dark/Light mode** — toggled via the moon icon, persists in localStorage
- **Responsive** — sidebar collapses to a hamburger on mobile
- **Installable PWA** — "Add to Home Screen" / install button, offline app shell
- **Charts** — Chart.js 4 (weight, calories, macros, consistency, radar)
- **No build step** — plain HTML/CSS/JS, served directly by PHP

---

## 🔒 Security Notes

- This is a **local-only, single-user** app. No authentication is included by design.
- All DB queries use **prepared statements** (PDO); date inputs are validated.
- `config.php` (your keys) and `data/` are **git-ignored** — never commit them.
- If you expose this on a network, add HTTP Basic Auth via `.htaccess`.

---

## 🔧 Configuration Reference (`config.php`)

| Constant | Default | Description |
|---|---|---|
| `AI_PROVIDER` | `auto` | `auto` / `anthropic` / `openai` |
| `ANTHROPIC_API_KEY` | `''` | Claude key (leave empty to skip) |
| `ANTHROPIC_MODEL` | `claude-opus-4-8` | Claude model to use |
| `OPENAI_API_KEY` | `''` | OpenAI key (leave empty to skip) |
| `OPENAI_MODEL` | `gpt-4o-mini` | OpenAI model to use |
| `AI_MAX_TOKENS` | `1500` | Max AI response length (both providers) |
| `APP_TIMEZONE` | `Asia/Karachi` | Your local timezone |
| `CARB_CALORIE_RATIO` | `0.45` | Auto carb target (% of calories) |
| `FAT_CALORIE_RATIO` | `0.25` | Auto fat target (% of calories) |
| `WATER_GOAL_LITERS` | `3.0` | Daily hydration goal |
| `WEEKLY_WORKOUT_GOAL` | `5` | Target workout days/week |

---

*FitTrack v2.0.0 — Built for local use. Stay consistent. 💪*
