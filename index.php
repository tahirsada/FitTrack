<?php
/**
 * index.php — Dashboard (Home Page)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'dashboard';
layout_header('Dashboard', $activePage);
?>

<!-- ── Today's Date Selector ─────────────────────────────── -->
<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem;letter-spacing:-0.5px">
            Good <?= date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening') ?> 💪
        </h2>
        <p class="text-muted-ft fs-sm mb-0">Here's your fitness snapshot for today.</p>
    </div>
    <div class="d-flex align-items-center gap-8">
        <input type="date" id="dashDate" class="form-control" style="width:160px"
               value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
        <a href="<?= base_url() ?>/today.php" class="btn btn-primary d-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i>
            <span class="d-none d-sm-inline">Log Today</span>
        </a>
    </div>
</div>

<!-- ── Loading Skeleton ───────────────────────────────────── -->
<div id="dashLoading" class="text-center py-5">
    <div class="spinner-border text-primary" style="width:2rem;height:2rem;border-width:3px"></div>
    <p class="text-muted-ft mt-3 fs-sm">Loading your data…</p>
</div>

<!-- ── Dashboard Content ─────────────────────────────────── -->
<div id="dashContent" style="display:none">

    <!-- Row 1: Key Stats ──────────────────────────────────── -->
    <div class="row g-3 mb-4" id="statsRow">
        <!-- Weight Change -->
        <div class="col-6 col-lg-3">
            <div class="stat-card green">
                <div class="stat-icon green"><i class="bi bi-arrow-down-up"></i></div>
                <div class="stat-label">Weight Change</div>
                <div class="stat-value" id="weightChange">—</div>
                <div class="stat-sub" id="weightSub">No data yet</div>
            </div>
        </div>
        <!-- Calories Today -->
        <div class="col-6 col-lg-3">
            <div class="stat-card blue">
                <div class="stat-icon blue"><i class="bi bi-fire"></i></div>
                <div class="stat-label">Calories Today</div>
                <div class="stat-value" id="calConsumed">—</div>
                <div class="stat-sub" id="calSub">of target</div>
            </div>
        </div>
        <!-- Workout Streak -->
        <div class="col-6 col-lg-3">
            <div class="stat-card orange">
                <div class="stat-icon orange"><i class="bi bi-lightning-charge-fill"></i></div>
                <div class="stat-label">Workout Streak</div>
                <div class="stat-value" id="streakVal">—</div>
                <div class="stat-sub" id="streakSub">days in a row</div>
            </div>
        </div>
        <!-- Water Intake -->
        <div class="col-6 col-lg-3">
            <div class="stat-card" style="--card-color: var(--accent)">
                <div class="stat-icon blue"><i class="bi bi-droplet-fill"></i></div>
                <div class="stat-label">Water Intake</div>
                <div class="stat-value" id="waterVal">—</div>
                <div class="stat-sub" id="waterSub">liters today</div>
            </div>
        </div>
    </div>

    <!-- Row 2: Calorie Engine ─────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div class="section-title">
                            <i class="bi bi-fire"></i> Calorie Balance
                        </div>
                        <div id="calorieBadge" class="badge-pill badge-green">On Track</div>
                    </div>

                    <!-- CICO Summary Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="nutrition-item calories rounded-ft">
                                <div class="value" id="cicoConsumed">0</div>
                                <div class="label">Consumed</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="nutrition-item rounded-ft" style="--n-color:var(--danger)">
                                <div class="value" id="cicoBurned" style="color:var(--danger)">0</div>
                                <div class="label">Burned</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="nutrition-item rounded-ft" style="--n-color:var(--warning)">
                                <div class="value" id="cicoNet" style="color:var(--warning)">0</div>
                                <div class="label">Net Calories</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="nutrition-item rounded-ft" style="--n-color:var(--accent)">
                                <div class="value" id="cicoRemaining" style="color:var(--accent)">0</div>
                                <div class="label">Remaining</div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar: Consumed vs Target -->
                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <span class="fs-xs fw-600 text-muted-ft">Calories vs Target</span>
                        <span class="fs-xs fw-600" id="calProgressLabel">0 / 0 kcal</span>
                    </div>
                    <div class="progress mb-3" style="height:10px">
                        <div class="progress-bar" id="calProgressBar" style="width:0%"></div>
                    </div>

                    <!-- Macro Row -->
                    <div class="row g-3">
                        <div class="col-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="macro-dot protein"></span>
                                <span class="fs-xs fw-600 text-muted-ft">Protein</span>
                            </div>
                            <div class="fw-700 fs-sm" id="macroProtein">— g</div>
                            <div class="progress mt-1" style="height:4px">
                                <div class="progress-bar" id="proteinBar" style="width:0%"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="macro-dot carbs"></span>
                                <span class="fs-xs fw-600 text-muted-ft">Carbs</span>
                            </div>
                            <div class="fw-700 fs-sm" id="macroCarbs">— g</div>
                            <div class="progress mt-1" style="height:4px">
                                <div class="progress-bar blue" id="carbsBar" style="width:0%"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="macro-dot fat"></span>
                                <span class="fs-xs fw-600 text-muted-ft">Fat</span>
                            </div>
                            <div class="fw-700 fs-sm" id="macroFat">— g</div>
                            <div class="progress mt-1" style="height:4px">
                                <div class="progress-bar orange" id="fatBar" style="width:0%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: Weekly + Workouts ─────────────────────────── -->
    <div class="row g-3 mb-4">
        <!-- Weekly Workout Progress -->
        <div class="col-12 col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="section-title mb-3">
                        <i class="bi bi-calendar-week"></i> This Week
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="goal-progress-ring">
                            <svg width="64" height="64" viewBox="0 0 64 64">
                                <circle cx="32" cy="32" r="26" fill="none" stroke="var(--surface-2)" stroke-width="6"/>
                                <circle cx="32" cy="32" r="26" fill="none" stroke="var(--primary)" stroke-width="6"
                                    stroke-dasharray="163.4" id="weekRingFill" stroke-dashoffset="163.4"
                                    stroke-linecap="round" style="transition:stroke-dashoffset 0.8s ease"/>
                            </svg>
                            <div class="ring-text" id="weekRingText">0/5</div>
                        </div>
                        <div>
                            <div class="fw-700" id="weekWorkoutText">0 of 5 workouts</div>
                            <div class="text-muted-ft fs-xs" id="weekRangeText">this week</div>
                            <div class="streak-badge mt-2" id="streakBadge">
                                <i class="bi bi-lightning-fill"></i>
                                <span id="streakBadgeText">0 day streak</span>
                            </div>
                        </div>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar" id="weekWorkoutBar" style="width:0%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Water Intake -->
        <div class="col-12 col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="section-title mb-3">
                        <i class="bi bi-droplet-fill" style="color:var(--accent)"></i> Hydration
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-700" id="waterDisplay">0 L</span>
                        <span class="text-muted-ft fs-xs">Goal: <?= WATER_GOAL_LITERS ?>L</span>
                    </div>
                    <div class="progress mb-3" style="height:8px">
                        <div class="progress-bar blue" id="waterBar" style="width:0%"></div>
                    </div>
                    <div class="water-bubbles" id="waterBubbles">
                        <!-- 8 bubbles = 8 × 375ml ≈ 3L -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 4: Charts ────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <!-- Weight Progress -->
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3">
                        <i class="bi bi-graph-up-arrow"></i> Weight Progress
                    </div>
                    <div class="chart-container" style="height:220px" id="weightChartWrap">
                        <canvas id="weightChart"></canvas>
                    </div>
                    <div id="weightChartEmpty" class="empty-state" style="display:none;padding:32px 0">
                        <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-graph-up"></i></div>
                        <p style="margin:0" class="fs-sm">Log your weight to see progress here.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calorie Trend -->
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3">
                        <i class="bi bi-bar-chart-fill"></i> Calorie Trend (14 days)
                    </div>
                    <div class="chart-container" style="height:220px" id="calChartWrap">
                        <canvas id="calChart"></canvas>
                    </div>
                    <div id="calChartEmpty" class="empty-state" style="display:none;padding:32px 0">
                        <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-bar-chart"></i></div>
                        <p style="margin:0" class="fs-sm">Log meals to see calorie trends.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <!-- Workout Consistency -->
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3">
                        <i class="bi bi-calendar-check"></i> Workout Consistency
                    </div>
                    <div class="chart-container" style="height:200px">
                        <canvas id="consistencyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Macros Doughnut -->
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3">
                        <i class="bi bi-pie-chart-fill"></i> Today's Macros
                    </div>
                    <div class="d-flex align-items-center gap-4" id="macroChartArea">
                        <div class="chart-container" style="height:180px;width:180px;flex-shrink:0">
                            <canvas id="macrosChart"></canvas>
                        </div>
                        <div class="flex-1" id="macroLegend">
                            <!-- Filled by JS -->
                        </div>
                    </div>
                    <div id="macroEmpty" class="empty-state" style="display:none;padding:24px 0">
                        <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-egg-fried"></i></div>
                        <p style="margin:0" class="fs-sm">Log meals to see macro breakdown.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 5: Active Goals + Recent Workouts ─────────────── -->
    <div class="row g-3 mb-4">
        <!-- Active Goals -->
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-header" style="margin-bottom:16px">
                        <div class="section-title"><i class="bi bi-trophy-fill"></i> Active Goals</div>
                        <a href="<?= base_url() ?>/goals.php" class="btn btn-ghost btn-sm">View All</a>
                    </div>
                    <div id="goalsListDash">
                        <div class="empty-state" style="padding:24px 0">
                            <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-trophy"></i></div>
                            <p style="margin:0" class="fs-sm">No active goals yet. <a href="<?= base_url() ?>/goals.php">Set one!</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Workouts -->
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-header" style="margin-bottom:16px">
                        <div class="section-title"><i class="bi bi-activity"></i> Recent Workouts</div>
                        <a href="<?= base_url() ?>/workouts.php" class="btn btn-ghost btn-sm">View All</a>
                    </div>
                    <div id="recentWorkoutsDash">
                        <div class="empty-state" style="padding:24px 0">
                            <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-person-walking"></i></div>
                            <p style="margin:0" class="fs-sm">No workouts yet. <a href="<?= base_url() ?>/today.php">Log one!</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div><!-- /dashContent -->

<script src="<?= base_url() ?>/assets/js/dashboard.js"></script>
<?php layout_footer(); ?>
