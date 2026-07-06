<?php
/**
 * db.php — Database Connection & Auto Table Creation
 * ---------------------------------------------------
 * Connects to SQLite, creates the /data directory if needed,
 * and auto-creates all tables on first run.
 * Include this file in every PHP page/API that needs DB access.
 */

require_once __DIR__ . '/config.php';

/**
 * Get (or create) the PDO SQLite connection.
 * Uses a static variable so we only open the connection once per request.
 */
function get_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    // Ensure /data directory exists
    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    try {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Enable WAL mode for better concurrent read performance
        $pdo->exec('PRAGMA journal_mode=WAL');
        $pdo->exec('PRAGMA foreign_keys=ON');

        // Auto-create all tables, then apply incremental migrations
        create_tables($pdo);
        migrate_schema($pdo);

        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
    }
}

/**
 * Create all application tables if they don't already exist.
 */
function create_tables(PDO $pdo): void {
    $pdo->exec("
        -- ── Profile (single row, id always = 1) ──────────────────────────────
        CREATE TABLE IF NOT EXISTS profile (
            id                INTEGER PRIMARY KEY,
            name              TEXT    NOT NULL DEFAULT 'User',
            age               INTEGER NOT NULL DEFAULT 25,
            gender            TEXT    NOT NULL DEFAULT 'male',
            height_cm         REAL    NOT NULL DEFAULT 175.0,
            weight_kg         REAL    NOT NULL DEFAULT 75.0,
            activity_level    TEXT    NOT NULL DEFAULT 'moderately',
            goal              TEXT    NOT NULL DEFAULT 'maintenance',
            calorie_target    INTEGER NOT NULL DEFAULT 2000,
            protein_target_g  INTEGER NOT NULL DEFAULT 150,
            created_at        TEXT    NOT NULL DEFAULT (datetime('now')),
            updated_at        TEXT    NOT NULL DEFAULT (datetime('now'))
        );

        -- Seed profile row if empty
        INSERT OR IGNORE INTO profile (id) VALUES (1);

        -- ── Workouts ──────────────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS workouts (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            date            TEXT    NOT NULL,
            exercise_name   TEXT    NOT NULL,
            muscle_group    TEXT    NOT NULL DEFAULT 'default',
            sets            INTEGER NOT NULL DEFAULT 1,
            reps            INTEGER NOT NULL DEFAULT 0,
            weight_kg       REAL    NOT NULL DEFAULT 0,
            duration_min    INTEGER NOT NULL DEFAULT 0,
            calories_burned INTEGER NOT NULL DEFAULT 0,
            notes           TEXT,
            created_at      TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_workouts_date ON workouts(date);

        -- ── Meal / Diet Logs ─────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS meal_logs (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            date        TEXT    NOT NULL,
            meal_type   TEXT    NOT NULL DEFAULT 'snack',
            food_name   TEXT    NOT NULL,
            quantity_g  REAL    NOT NULL DEFAULT 100,
            calories    REAL    NOT NULL DEFAULT 0,
            protein_g   REAL    NOT NULL DEFAULT 0,
            carbs_g     REAL    NOT NULL DEFAULT 0,
            fat_g       REAL    NOT NULL DEFAULT 0,
            notes       TEXT,
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_meals_date ON meal_logs(date);

        -- ── Weight Logs ──────────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS weight_logs (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            date        TEXT    NOT NULL,
            weight_kg   REAL    NOT NULL,
            notes       TEXT,
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_weight_date ON weight_logs(date);

        -- ── Body Measurements ────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS body_measurements (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            date            TEXT    NOT NULL,
            waist_cm        REAL,
            chest_cm        REAL,
            arms_cm         REAL,
            thighs_cm       REAL,
            hips_cm         REAL,
            shoulders_cm    REAL,
            notes           TEXT,
            created_at      TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_measurements_date ON body_measurements(date);

        -- ── Water Logs ───────────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS water_logs (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            date            TEXT    NOT NULL,
            amount_liters   REAL    NOT NULL DEFAULT 0,
            created_at      TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_water_date ON water_logs(date);

        -- ── Supplements ──────────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS supplements (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            date        TEXT    NOT NULL,
            name        TEXT    NOT NULL,
            taken       INTEGER NOT NULL DEFAULT 1,
            notes       TEXT,
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_supplements_date ON supplements(date);

        -- ── Goals ────────────────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS goals (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            title           TEXT    NOT NULL,
            type            TEXT    NOT NULL DEFAULT 'custom',
            target_value    REAL    NOT NULL DEFAULT 0,
            current_value   REAL    NOT NULL DEFAULT 0,
            unit            TEXT    NOT NULL DEFAULT '',
            deadline        TEXT,
            status          TEXT    NOT NULL DEFAULT 'active',
            notes           TEXT,
            created_at      TEXT    NOT NULL DEFAULT (datetime('now'))
        );

        -- ── Progress Notes ───────────────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS progress_notes (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            date        TEXT    NOT NULL,
            note        TEXT    NOT NULL,
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        );
        CREATE INDEX IF NOT EXISTS idx_notes_date ON progress_notes(date);

        -- ── Saved AI / Manual Plans ──────────────────────────────────────────
        CREATE TABLE IF NOT EXISTS saved_plans (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            title       TEXT    NOT NULL,
            type        TEXT    NOT NULL DEFAULT 'general',
            content     TEXT    NOT NULL,
            source      TEXT    NOT NULL DEFAULT 'manual',
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        );
    ");
}

/**
 * Apply incremental, idempotent schema migrations to existing databases.
 * CREATE TABLE IF NOT EXISTS never adds columns to an already-created table,
 * so new columns are added here via ALTER TABLE only when missing.
 */
function migrate_schema(PDO $pdo): void {
    $cols = array_column(
        $pdo->query('PRAGMA table_info(profile)')->fetchAll(),
        'name'
    );
    if (!in_array('carb_target_g', $cols, true)) {
        $pdo->exec('ALTER TABLE profile ADD COLUMN carb_target_g INTEGER NOT NULL DEFAULT 0');
    }
    if (!in_array('fat_target_g', $cols, true)) {
        $pdo->exec('ALTER TABLE profile ADD COLUMN fat_target_g INTEGER NOT NULL DEFAULT 0');
    }
}

// ─── Helper: send a JSON response and exit ────────────────────────────────────
function json_response(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ─── Helper: get today's date in Y-m-d format ────────────────────────────────
function today(): string {
    return date('Y-m-d');
}

/**
 * Validate / normalize a Y-m-d date string.
 * Returns the date if it is a real calendar date, otherwise the fallback
 * (defaults to today). Guards every API that filters by `date`.
 */
function valid_date(?string $date, ?string $fallback = null): string {
    $fallback ??= today();
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $fallback;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    return checkdate($m, $d, $y) ? $date : $fallback;
}

// ─── Calorie Engine Functions ─────────────────────────────────────────────────

/**
 * Calculate BMR using the Mifflin–St Jeor equation.
 */
function calculate_bmr(float $weight_kg, float $height_cm, int $age, string $gender): float {
    $bmr = (10 * $weight_kg) + (6.25 * $height_cm) - (5 * $age);
    return ($gender === 'male') ? $bmr + 5 : $bmr - 161;
}

/**
 * Calculate TDEE from BMR and activity level.
 */
function calculate_tdee(float $bmr, string $activity_level): float {
    $factors = ACTIVITY_FACTORS;
    $factor  = $factors[$activity_level] ?? 1.55;
    return round($bmr * $factor);
}

/**
 * Calculate recommended daily calorie target based on goal.
 */
function calculate_calorie_target(float $tdee, string $goal): int {
    $adjustments = GOAL_ADJUSTMENTS;
    return (int)($tdee + ($adjustments[$goal] ?? 0));
}

/**
 * Estimate calories burned for a workout using MET values.
 * calories = MET × weight_kg × duration_hours
 */
function estimate_calories_burned(string $muscle_group, float $weight_kg, int $duration_min): int {
    $mets = MET_VALUES;
    // Map muscle group to MET category
    $met_map = [
        'cardio'     => 'cardio',
        'hiit'       => 'hiit',
        'yoga'       => 'yoga',
        'swimming'   => 'swimming',
        'walking'    => 'walking',
        'cycling'    => 'cycling',
        'chest'      => 'weights',
        'back'       => 'weights',
        'legs'       => 'weights',
        'shoulders'  => 'weights',
        'arms'       => 'weights',
        'core'       => 'weights',
        'full_body'  => 'weights',
        'sports'     => 'sports',
    ];
    $category = $met_map[$muscle_group] ?? 'default';
    $met      = $mets[$category] ?? 4.0;
    return (int)round($met * $weight_kg * ($duration_min / 60));
}

/**
 * Get the user's profile from DB (always row id=1).
 */
function get_profile(): array {
    $pdo  = get_db();
    $stmt = $pdo->query('SELECT * FROM profile WHERE id = 1');
    $row  = $stmt->fetch();
    if (!$row) {
        return [];
    }
    // Attach calculated fields
    $row['bmr']             = (int)round(calculate_bmr($row['weight_kg'], $row['height_cm'], $row['age'], $row['gender']));
    $row['tdee']            = (int)round(calculate_tdee($row['bmr'], $row['activity_level']));
    $row['calorie_target']  = calculate_calorie_target($row['tdee'], $row['goal']);

    // Raw stored macro targets (0 = "auto"); kept so the profile form can show
    // the user's actual setting rather than the derived number.
    $row['carb_target_set'] = (int)($row['carb_target_g'] ?? 0);
    $row['fat_target_set']  = (int)($row['fat_target_g']  ?? 0);

    // Effective macro targets: use stored values, else derive from the calorie target.
    $row['carb_target_g'] = $row['carb_target_set'] > 0
        ? $row['carb_target_set']
        : (int)round(($row['calorie_target'] * CARB_CALORIE_RATIO) / 4);
    $row['fat_target_g'] = $row['fat_target_set'] > 0
        ? $row['fat_target_set']
        : (int)round(($row['calorie_target'] * FAT_CALORIE_RATIO) / 9);
    return $row;
}
