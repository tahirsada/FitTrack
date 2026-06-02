<?php
/**
 * api/analytics.php — Weekly/Monthly Analytics API
 */
require_once __DIR__ . '/../db.php';
$db      = get_db();
$period  = $_GET['period'] ?? 'weekly'; // 'weekly' or 'monthly'
$profile = get_profile();
$target  = $profile['calorie_target'] ?? 2000;
$tdee    = $profile['tdee']           ?? 2000;

if ($period === 'weekly') {
    // Last 4 weeks
    $weeks = [];
    for ($i = 3; $i >= 0; $i--) {
        $start = date('Y-m-d', strtotime("monday -{$i} weeks"));
        $end   = date('Y-m-d', strtotime("sunday -{$i} weeks"));

        // Calories
        $stmt = $db->prepare('SELECT AVG(daily_cal) as avg_cal FROM (
            SELECT date, SUM(calories) as daily_cal FROM meal_logs WHERE date BETWEEN ? AND ? GROUP BY date
        )');
        $stmt->execute([$start, $end]);
        $avgCal = (float)($stmt->fetchColumn() ?? 0);

        // Workouts
        $stmt = $db->prepare('SELECT COUNT(DISTINCT date) as days FROM workouts WHERE date BETWEEN ? AND ?');
        $stmt->execute([$start, $end]);
        $workoutDays = (int)$stmt->fetchColumn();

        // Weight change
        $stmt = $db->prepare('SELECT weight_kg FROM weight_logs WHERE date BETWEEN ? AND ? ORDER BY date ASC LIMIT 1');
        $stmt->execute([$start, $end]);
        $wStart = $stmt->fetchColumn();
        $stmt = $db->prepare('SELECT weight_kg FROM weight_logs WHERE date BETWEEN ? AND ? ORDER BY date DESC LIMIT 1');
        $stmt->execute([$start, $end]);
        $wEnd = $stmt->fetchColumn();
        $weightChange = ($wStart && $wEnd) ? round((float)$wEnd - (float)$wStart, 1) : null;

        // Burned
        $stmt = $db->prepare('SELECT SUM(calories_burned) as burned FROM workouts WHERE date BETWEEN ? AND ?');
        $stmt->execute([$start, $end]);
        $burned = (float)$stmt->fetchColumn();

        $weeks[] = [
            'label'         => 'Wk ' . date('M d', strtotime($start)),
            'start'         => $start,
            'end'           => $end,
            'avg_calories'  => round($avgCal),
            'workout_days'  => $workoutDays,
            'weight_change' => $weightChange,
            'calories_burned' => round($burned),
            'calorie_balance' => round($avgCal - $target),
        ];
    }

    // Recommendations
    $latest = end($weeks);
    $recs   = generate_recommendations($latest, $profile, 'weekly');

    json_response(['period' => 'weekly', 'data' => $weeks, 'recommendations' => $recs, 'profile' => $profile]);

} else {
    // Monthly: last 6 months
    $months = [];
    for ($i = 5; $i >= 0; $i--) {
        $start = date('Y-m-01', strtotime("-{$i} months"));
        $end   = date('Y-m-t',  strtotime("-{$i} months"));
        $label = date('M Y',    strtotime($start));

        $stmt = $db->prepare('SELECT AVG(daily_cal) as avg FROM (
            SELECT SUM(calories) as daily_cal FROM meal_logs WHERE date BETWEEN ? AND ? GROUP BY date
        )');
        $stmt->execute([$start, $end]);
        $avgCal = (float)($stmt->fetchColumn() ?? 0);

        $stmt = $db->prepare('SELECT COUNT(DISTINCT date) FROM workouts WHERE date BETWEEN ? AND ?');
        $stmt->execute([$start, $end]);
        $workoutDays = (int)$stmt->fetchColumn();

        $stmt = $db->prepare('SELECT weight_kg FROM weight_logs WHERE date BETWEEN ? AND ? ORDER BY date DESC LIMIT 1');
        $stmt->execute([$start, $end]);
        $weight = $stmt->fetchColumn();

        $months[] = [
            'label'        => $label,
            'start'        => $start,
            'end'          => $end,
            'avg_calories' => round($avgCal),
            'workout_days' => $workoutDays,
            'weight'       => $weight ? round((float)$weight, 1) : null,
        ];
    }
    json_response(['period' => 'monthly', 'data' => $months, 'profile' => $profile]);
}

/**
 * Generate plain-language recommendations from the latest week's stats.
 */
function generate_recommendations(array $week, array $profile, string $period): array {
    $recs = [];
    $goal = $profile['goal'] ?? 'maintenance';
    $target = $profile['calorie_target'] ?? 2000;

    // Calorie balance
    $balance = $week['calorie_balance'] ?? 0;
    if (abs($balance) < 100) {
        $recs[] = ['type' => 'success', 'icon' => 'bi-check-circle', 'text' =>
            "Calories are spot-on — averaging just " . abs($balance) . " kcal from your target. Keep it up!"];
    } elseif ($balance > 300) {
        $recs[] = ['type' => 'warning', 'icon' => 'bi-exclamation-triangle', 'text' =>
            "You're averaging " . $balance . " kcal above target. " .
            ($goal === 'fat_loss' ? "Try reducing portion sizes to stay in your deficit." :
            "A small surplus is fine for muscle gain — just monitor the scale.")];
    } elseif ($balance < -300) {
        $recs[] = ['type' => 'info', 'icon' => 'bi-info-circle', 'text' =>
            "You're averaging " . abs($balance) . " kcal below target. " .
            ($goal === 'muscle_gain' ? "Eat more! You won't build muscle in a deep deficit." :
            "Great for fat loss — make sure you're getting enough protein.")];
    }

    // Workout frequency
    $wd = $week['workout_days'] ?? 0;
    if ($wd === 0) {
        $recs[] = ['type' => 'warning', 'icon' => 'bi-person-walking', 'text' =>
            "No workouts logged this week. Try to get at least 3 sessions in!"];
    } elseif ($wd >= 5) {
        $recs[] = ['type' => 'success', 'icon' => 'bi-trophy', 'text' =>
            "Excellent consistency — {$wd} workout days this week! Make sure you're getting enough recovery."];
    } elseif ($wd >= 3) {
        $recs[] = ['type' => 'info', 'icon' => 'bi-calendar-check', 'text' =>
            "{$wd} workouts this week — solid progress. Can you squeeze in one more?"];
    }

    // Weight change
    $wc = $week['weight_change'] ?? null;
    if ($wc !== null) {
        if ($goal === 'fat_loss' && $wc > 0.5) {
            $recs[] = ['type' => 'warning', 'icon' => 'bi-arrow-up', 'text' =>
                "Weight up {$wc} kg this week on a supposed deficit — check your portions or sodium intake."];
        } elseif ($goal === 'fat_loss' && $wc < -1.5) {
            $recs[] = ['type' => 'warning', 'icon' => 'bi-arrow-down', 'text' =>
                "Weight dropped {$wc} kg — losing too fast. Make sure you're not under-eating protein."];
        } elseif ($goal === 'muscle_gain' && $wc < 0) {
            $recs[] = ['type' => 'warning', 'icon' => 'bi-arrow-down', 'text' =>
                "Weight down {$wc} kg while trying to gain — eat more, especially around workouts."];
        } elseif ($goal === 'muscle_gain' && $wc > 0 && $wc <= 0.5) {
            $recs[] = ['type' => 'success', 'icon' => 'bi-graph-up', 'text' =>
                "Weight up {$wc} kg — perfect lean-bulk pace. Stay the course!"];
        }
    }

    if (empty($recs)) {
        $recs[] = ['type' => 'info', 'icon' => 'bi-bar-chart', 'text' =>
            "Log more data (meals, workouts, weight) to get personalized recommendations."];
    }

    return $recs;
}
