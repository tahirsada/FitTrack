# FitTrack — Personal Fitness Tracker

A **single-user, locally-hosted** fitness tracker built with PHP + SQLite + Vanilla JS.  
No login, no server required (beyond PHP), no external DB.

---

## 🚀 Quick Start (MAMP)

1. **Copy project** to your MAMP htdocs folder:
   ```
   /Applications/MAMP/htdocs/gym/
   ```

2. **Start MAMP** — ensure Apache + PHP are running.

3. **Open in browser:**
   ```
   http://localhost:8888/gym/
   ```
   > If MAMP uses port 80: `http://localhost/gym/`

4. **First run:** The SQLite database (`data/tracker.db`) is created automatically. No manual setup needed.

5. **Set your profile** → Visit `http://localhost:8888/gym/profile.php` and enter your:
   - Name, Age, Gender, Height, Weight
   - Activity Level
   - Primary Goal (Fat Loss / Muscle Gain / Maintenance)
   
   This auto-calculates your **BMR**, **TDEE**, and **daily calorie target**.

---

## 📁 Folder Structure

```
gym/
├── index.php          Dashboard (home)
├── config.php         ← Edit this for API key + settings
├── db.php             DB connection + auto table creation
├── today.php          Log today's progress (master form)
├── workouts.php       Workout history + stats
├── diet.php           Diet tracker
├── weight.php         Weight + measurements
├── goals.php          Goal setting + tracking
├── analytics.php      Weekly/monthly analytics
├── ai_coach.php       AI Fitness Coach
├── profile.php        Profile + settings
│
├── api/               PHP JSON endpoints (called via fetch())
│   ├── dashboard.php
│   ├── workouts.php
│   ├── diet.php
│   ├── weight.php
│   ├── measurements.php
│   ├── water.php
│   ├── supplements.php
│   ├── goals.php
│   ├── analytics.php
│   ├── ai_coach.php
│   ├── saved_plans.php
│   ├── notes.php
│   └── profile.php
│
├── assets/
│   ├── css/style.css  Custom design system + dark mode
│   └── js/            Page-specific JavaScript files
│
├── includes/
│   └── layout.php     Shared sidebar + header
│
└── data/
    └── tracker.db     ← SQLite database (auto-created)
```

---

## 🤖 AI Coach Setup

The AI Coach works in two modes:

### Mode 1: Manual (default, no cost)
Works out of the box. You type a prompt and write your own plan in the editor, then save it. Full app works without any API key.

### Mode 2: AI-Powered (OpenAI)
1. Get an API key from [platform.openai.com/api-keys](https://platform.openai.com/api-keys)
2. Open `config.php` and paste it:
   ```php
   define('OPENAI_API_KEY', 'sk-your-key-here');
   ```
3. The AI reads your actual profile, recent workouts, meals, and weight before responding.
4. Default model: `gpt-4o-mini` (fast, cheap). Change in `config.php`:
   ```php
   define('OPENAI_MODEL', 'gpt-4o');
   ```

> **Privacy:** Your data stays local. It's only sent to OpenAI when you click "Ask AI Coach."

---

## 🧮 Calorie Engine

| Formula | Detail |
|---|---|
| **BMR** | Mifflin–St Jeor: `10×W + 6.25×H − 5×A + 5` (male) / `−161` (female) |
| **TDEE** | `BMR × activity factor` (1.2 – 1.9) |
| **Target** | Fat Loss: `TDEE − 500` · Muscle Gain: `TDEE + 300` · Maintenance: `TDEE` |
| **Workout burn** | `MET × weight_kg × (duration_min / 60)` |

---

## 🗄️ Database

SQLite file at `data/tracker.db`. **All 11 tables** are created automatically on first run:

`profile`, `workouts`, `meal_logs`, `weight_logs`, `body_measurements`,
`water_logs`, `supplements`, `goals`, `progress_notes`, `saved_plans`

**Backup:** Just copy `data/tracker.db` anywhere.

---

## 🎨 UI Features

- **Dark/Light mode** — toggled via moon icon, persists in localStorage
- **Responsive** — sidebar collapses to hamburger on mobile
- **Color theme** — Green (#22c55e) + Blue (#3b82f6) on dark slate backgrounds
- **Charts** — Chart.js 4 (weight, calories, macros, consistency, radar)
- **No build step** — plain HTML/CSS/JS, works directly

---

## 🔒 Security Notes

- This is a **local-only, single-user** app. No authentication is included by design.
- All DB queries use **prepared statements** (PDO).
- If you expose this on a network, add HTTP Basic Auth via `.htaccess`.
- Never commit `config.php` with a real API key to a public repo.

---

## 🔧 Configuration Reference (`config.php`)

| Constant | Default | Description |
|---|---|---|
| `OPENAI_API_KEY` | `''` | OpenAI key (leave empty for manual mode) |
| `OPENAI_MODEL` | `gpt-4o-mini` | AI model to use |
| `OPENAI_MAX_TOKENS` | `1500` | Max response length |
| `APP_TIMEZONE` | `Asia/Karachi` | Your local timezone |
| `WATER_GOAL_LITERS` | `3.0` | Daily hydration goal |
| `WEEKLY_WORKOUT_GOAL` | `5` | Target workout days/week |

---

## 📱 Running with PHP Built-in Server (no MAMP)

```bash
cd /path/to/gym
php -S localhost:8000
```
Then open `http://localhost:8000/`

---

*FitTrack v1.0.0 — Built for local use. Stay consistent. 💪*
