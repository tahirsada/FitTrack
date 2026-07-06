<?php
/**
 * api/dashboard.php — Dashboard Summary API
 * -------------------------------------------
 * Returns all data needed for the dashboard in one JSON call.
 * GET api/dashboard.php?date=YYYY-MM-DD (defaults to today)
 */
require_once __DIR__ . '/../db.php';

$db   = get_db();
$date = valid_date($_GET['date'] ?? null);

// ── Profile ──────────────────────────────────────────────────────────────────
$profile = get_profile();
$tdee    = $profile['tdee']           ?? 2000;
$target  = $profile['calorie_target'] ?? 2000;
$weight  = $profile['weight_kg']      ?? 75;

// ── Today: Calories consumed ──────────────────────────────────────────────────
$stmt = $db->prepare('SELECT SUM(calories) as total_cal, SUM(protein_g) as total_protein,
                             SUM(carbs_g) as total_carbs, SUM(fat_g) as total_fat
                      FROM meal_logs WHERE date = ?');
$stmt->execute([$date]);
$todayDiet = $stmt->fetch();

$consumed = (float)($todayDiet['total_cal']     ?? 0);
$protein  = (float)($todayDiet['total_protein'] ?? 0);
$carbs    = (float)($todayDiet['total_carbs']   ?? 0);
$fat      = (float)($todayDiet['total_fat']     ?? 0);

// ── Today: Calories burned (workouts) ────────────────────────────────────────
$stmt = $db->prepare('SELECT SUM(calories_burned) as burned FROM workouts WHERE date = ?');
$stmt->execute([$date]);
$burned = (float)($stmt->fetchColumn() ?? 0);

// ── Today: Water ─────────────────────────────────────────────────────────────
$stmt = $db->prepare('SELECT SUM(amount_liters) as water FROM water_logs WHERE date = ?');
$stmt->execute([$date]);
$water = (float)($stmt->fetchColumn() ?? 0);

// ── Today: Weight log ────────────────────────────────────────────────────────
$stmt = $db->prepare('SELECT weight_kg FROM weight_logs WHERE date <= ? ORDER BY date DESC LIMIT 1');
$stmt->execute([$date]);
$currentWeight = $stmt->fetchColumn();

// Starting weight (earliest entry)
$startWeight = $db->query('SELECT weight_kg FROM weight_logs ORDER BY date ASC LIMIT 1')->fetchColumn();

// ── Today: Workout count ─────────────────────────────────────────────────────
$stmt = $db->prepare('SELECT COUNT(*) FROM workouts WHERE date = ?');
$stmt->execute([$date]);
$workoutsToday = (int)$stmt->fetchColumn();

// ── Weekly Stats ──────────────────────────────────────────────────────────────
// Workouts this week (Mon–Sun)
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd   = date('Y-m-d', strtotime('sunday this week'));
$stmt = $db->prepare('SELECT COUNT(DISTINCT date) as days FROM workouts WHERE date BETWEEN ? AND ?');
$stmt->execute([$weekStart, $weekEnd]);
$workoutsThisWeek = (int)$stmt->fetchColumn();

// Streak: consecutive days with at least one workout (going backwards from today)
$streak = 0;
$checkDate = $date;
while (true) {
    $stmt = $db->prepare('SELECT COUNT(*) FROM workouts WHERE date = ?');
    $stmt->execute([$checkDate]);
    if ((int)$stmt->fetchColumn() > 0) {
        $streak++;
        $checkDate = date('Y-m-d', strtotime($checkDate . ' -1 day'));
    } else {
        break;
    }
}

// Total calories burned (all time)
$totalBurned = (float)$db->query('SELECT SUM(calories_burned) FROM workouts')->fetchColumn();

// ── Weight Chart (last 14 days) ───────────────────────────────────────────────
$stmt = $db->prepare('SELECT date, weight_kg FROM weight_logs WHERE date >= ? ORDER BY date ASC');
$stmt->execute([date('Y-m-d', strtotime('-13 days'))]);
$weightHistory = $stmt->fetchAll();

// ── Calorie Trend (last 14 days) ─────────────────────────────────────────────
$stmt = $db->prepare('
    SELECT ml.date, 
           COALESCE(SUM(ml.calories), 0) as consumed,
           COALESCE((SELECT SUM(w.calories_burned) FROM workouts w WHERE w.date = ml.date), 0) as burned
    FROM meal_logs ml
    WHERE ml.date >= ?
    GROUP BY ml.date
    ORDER BY ml.date ASC
');
$stmt->execute([date('Y-m-d', strtotime('-13 days'))]);
$calorieTrend = $stmt->fetchAll();

// ── Workout Consistency (last 14 days) ────────────────────────────────────────
$stmt = $db->prepare('
    SELECT date, COUNT(*) as count
    FROM workouts 
    WHERE date >= ?
    GROUP BY date
    ORDER BY date ASC
');
$stmt->execute([date('Y-m-d', strtotime('-13 days'))]);
$workoutConsistency = $stmt->fetchAll();

// ── Body Measurements Trend ───────────────────────────────────────────────────
$stmt = $db->prepare('SELECT date, waist_cm, chest_cm, arms_cm, thighs_cm FROM body_measurements ORDER BY date ASC LIMIT 10');
$stmt->execute();
$measurementsTrend = $stmt->fetchAll();

// ── Recent workouts ───────────────────────────────────────────────────────────
$stmt = $db->prepare('SELECT date, exercise_name, muscle_group, sets, reps, weight_kg, calories_burned
                      FROM workouts ORDER BY date DESC, id DESC LIMIT 5');
$stmt->execute();
$recentWorkouts = $stmt->fetchAll();

// ── Active Goals ─────────────────────────────────────────────────────────────
$stmt = $db->prepare('SELECT * FROM goals WHERE status = ? ORDER BY created_at DESC LIMIT 5');
$stmt->execute(['active']);
$activeGoals = $stmt->fetchAll();

// ── Net calories (CICO) ──────────────────────────────────────────────────────
$net       = $consumed - $burned;
$vsTarget  = $consumed - $target;
$vsTDEE    = $consumed - $tdee;

json_response([
    'date'           => $date,
    'profile'        => $profile,
    'today'          => [
        'consumed'       => round($consumed),
        'burned'         => round($burned),
        'net'            => round($net),
        'target'         => $target,
        'vs_target'      => round($vsTarget),
        'tdee'           => $tdee,
        'remaining'      => max(0, $target - $consumed),
        'protein'        => round($protein, 1),
        'carbs'          => round($carbs, 1),
        'fat'            => round($fat, 1),
        'water_liters'   => round($water, 2),
        'workouts_count' => $workoutsToday,
    ],
    'weight'         => [
        'current'    => $currentWeight ? round($currentWeight, 1) : null,
        'start'      => $startWeight   ? round($startWeight, 1)   : null,
        'change'     => ($currentWeight && $startWeight) ? round($currentWeight - $startWeight, 1) : null,
    ],
    'weekly'         => [
        'workouts_done'  => $workoutsThisWeek,
        'workouts_goal'  => WEEKLY_WORKOUT_GOAL,
        'streak'         => $streak,
        'total_burned'   => round($totalBurned),
        'week_start'     => $weekStart,
        'week_end'       => $weekEnd,
    ],
    'charts'         => [
        'weight_history'      => $weightHistory,
        'calorie_trend'       => $calorieTrend,
        'workout_consistency' => $workoutConsistency,
        'measurements_trend'  => $measurementsTrend,
    ],
    'recent_workouts' => $recentWorkouts,
    'active_goals'    => $activeGoals,
    'water_goal'      => WATER_GOAL_LITERS,
]);
