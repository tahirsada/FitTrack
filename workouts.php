<?php
/**
 * workouts.php — Workout Tracker Page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'workouts';
layout_header('Workout Tracker', $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">Workout Tracker</h2>
        <p class="text-muted-ft fs-sm mb-0">Full exercise history, statistics, and progress.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <input type="date" id="filterDate" class="form-control" style="width:160px">
        <button class="btn btn-ghost" id="clearFilter">All Time</button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWorkoutModal">
            <i class="bi bi-plus-lg me-1"></i> Add Exercise
        </button>
    </div>
</div>

<!-- ── Stats Row ────────────────────────────────────────────── -->
<div class="row g-3 mb-4 animate-fade-in">
    <div class="col-6 col-lg-3">
        <div class="stat-card green">
            <div class="stat-icon green"><i class="bi bi-activity"></i></div>
            <div class="stat-label">Total Sessions</div>
            <div class="stat-value" id="statSessions">—</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card blue">
            <div class="stat-icon blue"><i class="bi bi-fire"></i></div>
            <div class="stat-label">Total Burned</div>
            <div class="stat-value" id="statBurned">—</div>
            <div class="stat-sub">kcal all time</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card orange">
            <div class="stat-icon orange"><i class="bi bi-calendar-week"></i></div>
            <div class="stat-label">This Week</div>
            <div class="stat-value" id="statWeek">—</div>
            <div class="stat-sub">workout days</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-lightning-charge-fill"></i></div>
            <div class="stat-label">Streak</div>
            <div class="stat-value" id="statStreak">—</div>
            <div class="stat-sub">days</div>
        </div>
    </div>
</div>

<!-- ── Charts + Table ───────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-pie-chart-fill"></i> By Muscle Group</div>
                <div class="chart-container" style="height:240px">
                    <canvas id="muscleGroupChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-bar-chart"></i> Weekly Volume (last 8 weeks)</div>
                <div class="chart-container" style="height:240px">
                    <canvas id="volumeChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Workout History Table ─────────────────────────────────── -->
<div class="card animate-fade-in">
    <div class="card-body">
        <div class="section-header mb-3">
            <div class="section-title"><i class="bi bi-clock-history"></i> Exercise History</div>
            <div class="d-flex gap-2">
                <input type="text" id="searchExercise" class="form-control" placeholder="🔍 Search…" style="width:200px">
                <select id="filterGroup" class="form-select" style="width:160px">
                    <option value="">All Groups</option>
                    <option value="chest">Chest</option>
                    <option value="back">Back</option>
                    <option value="legs">Legs</option>
                    <option value="shoulders">Shoulders</option>
                    <option value="arms">Arms</option>
                    <option value="core">Core</option>
                    <option value="cardio">Cardio</option>
                    <option value="full_body">Full Body</option>
                </select>
            </div>
        </div>
        <div id="workoutTableWrap">
            <div class="text-center py-4">
                <div class="spinner-border text-primary"></div>
            </div>
        </div>
    </div>
</div>

<!-- ── Add Workout Modal ────────────────────────────────────── -->
<div class="modal fade" id="addWorkoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Exercise</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="modalWorkoutForm">
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" id="modalDate" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Exercise Name *</label>
                        <input type="text" name="exercise_name" class="form-control" placeholder="e.g. Bench Press" required list="exerciseList2">
                        <datalist id="exerciseList2">
                            <option value="Bench Press"><option value="Squat"><option value="Deadlift">
                            <option value="Overhead Press"><option value="Barbell Row"><option value="Pull-Up">
                            <option value="Lat Pulldown"><option value="Dumbbell Curl"><option value="Running">
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Muscle Group</label>
                        <select name="muscle_group" class="form-select">
                            <option value="chest">Chest</option><option value="back">Back</option>
                            <option value="legs">Legs</option><option value="shoulders">Shoulders</option>
                            <option value="arms">Arms</option><option value="core">Core</option>
                            <option value="cardio">Cardio</option><option value="full_body">Full Body</option>
                            <option value="hiit">HIIT</option>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label">Sets</label>
                            <input type="number" name="sets" class="form-control" value="3" min="1">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Reps</label>
                            <input type="number" name="reps" class="form-control" value="10" min="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Weight (kg)</label>
                            <input type="number" name="weight_kg" class="form-control" value="0" step="0.5">
                        </div>
                    </div>
                    <div class="mb-3 mt-2">
                        <label class="form-label">Duration (min)</label>
                        <input type="number" name="duration_min" class="form-control" value="45" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="saveWorkoutBtn">Save Exercise</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/workouts.js"></script>
<?php layout_footer(); ?>
