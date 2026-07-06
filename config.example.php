<?php
/**
 * config.php — Application Configuration
 * ----------------------------------------
 * Edit this file to configure your Personal Fitness Tracker.
 * Keep this file private — do NOT commit API keys to version control.
 * (A .gitignore is included that already excludes this file.)
 */

// ─── AI Coach Provider ────────────────────────────────────────────────────────
// The AI Coach is provider-agnostic. Choose which LLM provider to use:
//   'auto'      → use Anthropic if its key is set, else OpenAI, else manual mode
//   'anthropic' → force Anthropic Claude
//   'openai'    → force OpenAI
define('AI_PROVIDER', 'auto');

// ─── Anthropic (Claude) ───────────────────────────────────────────────────────
// Get a key at: https://console.anthropic.com/settings/keys
define('ANTHROPIC_API_KEY', '');
// Latest, most capable model. Use 'claude-haiku-4-5' for a faster/cheaper option.
define('ANTHROPIC_MODEL', 'claude-opus-4-8');

// ─── OpenAI ───────────────────────────────────────────────────────────────────
// Get a key at: https://platform.openai.com/api-keys. Leave empty to skip.
define('OPENAI_API_KEY', '');
define('OPENAI_MODEL', 'gpt-4o-mini');

// Maximum tokens for AI coach responses (applies to both providers)
define('AI_MAX_TOKENS', 1500);
// Backwards-compatible alias used by older code paths
define('OPENAI_MAX_TOKENS', AI_MAX_TOKENS);

// ─── Database ─────────────────────────────────────────────────────────────────
// Path to the SQLite database file (relative to project root)
define('DB_PATH', __DIR__ . '/data/tracker.db');

// ─── Application ──────────────────────────────────────────────────────────────
define('APP_NAME', 'FitTrack');
define('APP_VERSION', '2.0.0');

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

// ─── Macro Split Defaults (% of calories) — used to seed carb/fat targets ─────
// Protein target is set per-profile; the remaining calories are split between
// carbs and fat using these ratios. 4 kcal/g for carbs, 9 kcal/g for fat.
define('CARB_CALORIE_RATIO', 0.45); // 45% of calories from carbs
define('FAT_CALORIE_RATIO',  0.25); // 25% of calories from fat

// ─── Water Goal (liters/day) ──────────────────────────────────────────────────
define('WATER_GOAL_LITERS', 3.0);

// ─── Weekly Workout Goal ─────────────────────────────────────────────────────
define('WEEKLY_WORKOUT_GOAL', 5);

// Apply timezone
date_default_timezone_set(APP_TIMEZONE);

// ─── Portable Base Path ───────────────────────────────────────────────────────
/**
 * Auto-detect the URL base path the app is served from, so it works in ANY
 * folder or host with zero configuration:
 *   /FitTrack/index.php  → "/FitTrack"
 *   /gym/index.php       → "/gym"
 *   /index.php (docroot) → ""        (php -S from the project root)
 *
 * Used in PHP via base_url() and exposed to JS as window.FT_BASE.
 */
function base_url(): string {
    static $base = null;
    if ($base !== null) return $base;

    // SCRIPT_NAME for a front-end page is e.g. /FitTrack/profile.php
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir    = str_replace('\\', '/', dirname($script));
    // Normalize: drop trailing slash; treat docroot ("/" or ".") as empty
    $dir = rtrim($dir, '/');
    if ($dir === '' || $dir === '.' || $dir === '/') {
        $base = '';
    } else {
        $base = $dir;
    }
    return $base;
}

// ─── AI Provider Resolution ───────────────────────────────────────────────────
/**
 * Determine which AI provider is active given the configured keys and AI_PROVIDER.
 * Returns 'anthropic', 'openai', or null (manual mode).
 */
function ai_provider(): ?string {
    $hasAnthropic = !empty(ANTHROPIC_API_KEY);
    $hasOpenAI    = !empty(OPENAI_API_KEY);

    switch (AI_PROVIDER) {
        case 'anthropic': return $hasAnthropic ? 'anthropic' : null;
        case 'openai':    return $hasOpenAI    ? 'openai'    : null;
        case 'auto':
        default:
            if ($hasAnthropic) return 'anthropic';
            if ($hasOpenAI)    return 'openai';
            return null;
    }
}

/** Human-friendly model label for the active provider (or 'Manual Mode'). */
function ai_model_label(): string {
    return match (ai_provider()) {
        'anthropic' => ANTHROPIC_MODEL,
        'openai'    => OPENAI_MODEL,
        default     => 'Manual Mode',
    };
}

/** True when an AI provider is configured (i.e. not manual mode). */
function ai_configured(): bool {
    return ai_provider() !== null;
}
