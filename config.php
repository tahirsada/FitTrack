<?php
/**
 * config.php — Application Configuration
 * ----------------------------------------
 * Edit this file to configure your Personal Fitness Tracker.
 * Keep this file private — do NOT commit API keys to version control.
 */

// ─── OpenAI API ───────────────────────────────────────────────────────────────
// Paste your OpenAI API key here. Leave empty string to use manual plan mode.
// Get a key at: https://platform.openai.com/api-keys
define('OPENAI_API_KEY', '');

// OpenAI model to use (gpt-4o-mini is fast and cheap, gpt-4o for best quality)
define('OPENAI_MODEL', 'gpt-4o-mini');

// Maximum tokens for AI coach responses
define('OPENAI_MAX_TOKENS', 1500);

// ─── Database ─────────────────────────────────────────────────────────────────
// Path to the SQLite database file (relative to project root)
define('DB_PATH', __DIR__ . '/data/tracker.db');

// ─── Application ──────────────────────────────────────────────────────────────
define('APP_NAME', 'FitTrack');
define('APP_VERSION', '1.0.0');

// Default timezone — change to your local timezone
// Full list: https://www.php.net/manual/en/timezones.php
define('APP_TIMEZONE', 'Asia/Karachi');

// ─── Calorie Engine — MET Values for Calorie Burn Estimation ─────────────────
// MET (Metabolic Equivalent of Task) — multiply by weight (kg) × hours
define('MET_VALUES', [
    'cardio'     => 7.0,   // Running, cycling, elliptical
    'weights'    => 4.0,   // Weight training, resistance
    'hiit'       => 8.0,   // High-intensity interval training
    'yoga'       => 3.0,   // Yoga, stretching, pilates
    'sports'     => 6.0,   // Basketball, football, etc.
    'swimming'   => 6.0,   // Swimming laps
    'walking'    => 3.5,   // Brisk walking
    'cycling'    => 7.5,   // Cycling outdoors
    'default'    => 4.0,   // Generic / unknown exercise
]);

// ─── Activity Level Multipliers (for TDEE calculation) ───────────────────────
define('ACTIVITY_FACTORS', [
    'sedentary'   => 1.2,    // Little or no exercise, desk job
    'lightly'     => 1.375,  // Light exercise 1–3 days/week
    'moderately'  => 1.55,   // Moderate exercise 3–5 days/week
    'very'        => 1.725,  // Hard exercise 6–7 days/week
    'super'       => 1.9,    // Very hard exercise, physical job
]);

// ─── Goal Calorie Adjustments (vs TDEE) ──────────────────────────────────────
define('GOAL_ADJUSTMENTS', [
    'fat_loss'      => -500,  // 500 kcal deficit → ~0.5 kg/week loss
    'muscle_gain'   => +300,  // 300 kcal surplus → lean bulk
    'maintenance'   => 0,     // Match TDEE exactly
]);

// ─── Water Goal (liters/day) ──────────────────────────────────────────────────
define('WATER_GOAL_LITERS', 3.0);

// ─── Weekly Workout Goal ─────────────────────────────────────────────────────
define('WEEKLY_WORKOUT_GOAL', 5);

// Apply timezone
date_default_timezone_set(APP_TIMEZONE);
