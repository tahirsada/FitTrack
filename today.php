<?php
/**
 * today.php — Add Today's Progress (Master Form)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'today';
layout_header("Today's Progress", $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem;letter-spacing:-0.5px">Log Today's Progress</h2>
        <p class="text-muted-ft fs-sm mb-0">Track everything in one place, then see it on your dashboard instantly.</p>
    </div>
    <input type="date" id="logDate" class="form-control" style="width:170px"
           value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
</div>

<!-- ── Section Tabs ─────────────────────────────────────────── -->
<div class="section-tabs mb-4 animate-fade-in">
    <button class="section-tab active" data-tab="workout"   id="tab-workout">💪 Workout</button>
    <button class="section-tab"        data-tab="diet"      id="tab-diet">🥗 Diet</button>
    <button class="section-tab"        data-tab="body"      id="tab-body">⚖️ Body</button>
    <button class="section-tab"        data-tab="hydration" id="tab-hydration">💧 Hydration</button>
    <button class="section-tab"        data-tab="supps"     id="tab-supps">💊 Supplements</button>
    <button class="section-tab"        data-tab="notes"     id="tab-notes">📝 Notes</button>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB: WORKOUT
     ═══════════════════════════════════════════════════════════ -->
<div class="tab-pane animate-fade-in" id="pane-workout">
    <div class="row g-4">
        <!-- Add Exercise Form -->
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3"><i class="bi bi-plus-circle"></i> Add Exercise</div>
                    <form id="workoutForm" autocomplete="off">
                        <div class="mb-3">
                            <label class="form-label">Exercise Name *</label>
                            <input type="text" name="exercise_name" id="exerciseName" class="form-control"
                                   placeholder="e.g. Bench Press, Squat…" required list="exerciseList">
                            <datalist id="exerciseList">
                                <option value="Bench Press"><option value="Incline Bench Press">
                                <option value="Squat"><option value="Romanian Deadlift">
                                <option value="Deadlift"><option value="Overhead Press">
                                <option value="Barbell Row"><option value="Pull-Up">
                                <option value="Lat Pulldown"><option value="Dumbbell Curl">
                                <option value="Tricep Pushdown"><option value="Leg Press">
                                <option value="Leg Curl"><option value="Calf Raise">
                                <option value="Plank"><option value="Crunches">
                                <option value="Running"><option value="Cycling">
                                <option value="Jump Rope"><option value="Burpees">
                            </datalist>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Muscle Group</label>
                            <select name="muscle_group" class="form-select" id="muscleGroup">
                                <option value="chest">Chest</option>
                                <option value="back">Back</option>
                                <option value="legs">Legs</option>
                                <option value="shoulders">Shoulders</option>
                                <option value="arms">Arms</option>
                                <option value="core">Core</option>
                                <option value="cardio">Cardio</option>
                                <option value="full_body">Full Body</option>
                                <option value="hiit">HIIT</option>
                                <option value="yoga">Yoga / Flexibility</option>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label">Sets</label>
                                <input type="number" name="sets" class="form-control" value="3" min="1" max="20">
                            </div>
                            <div class="col-4">
                                <label class="form-label">Reps</label>
                                <input type="number" name="reps" class="form-control" value="10" min="0" max="999">
                            </div>
                            <div class="col-4">
                                <label class="form-label">Weight (kg)</label>
                                <input type="number" name="weight_kg" class="form-control" value="0" min="0" step="0.5">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration (minutes)</label>
                            <input type="number" name="duration_min" id="durationMin" class="form-control"
                                   value="45" min="0" max="300">
                            <div class="mt-1 fs-xs text-muted-ft" id="burnEstimate">
                                🔥 Estimated burn: calculating…
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"
                                      placeholder="How did it go? PRs, form notes…"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="workoutSubmitBtn">
                            <i class="bi bi-plus-lg me-1"></i> Add Exercise
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Today's Exercises List -->
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <div class="section-header mb-3" style="margin-bottom:0">
                        <div class="section-title"><i class="bi bi-list-check"></i> Today's Exercises</div>
                        <span class="badge-pill badge-green" id="calBurnedBadge">0 kcal burned</span>
                    </div>
                    <div id="workoutList" class="mt-3">
                        <div class="empty-state" style="padding:32px 0">
                            <div class="empty-state-icon"><i class="bi bi-activity"></i></div>
                            <h4>No exercises logged yet</h4>
                            <p>Add your first exercise using the form on the left.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB: DIET
     ═══════════════════════════════════════════════════════════ -->
<div class="tab-pane animate-fade-in" id="pane-diet" style="display:none">
    <div class="row g-4">
        <!-- Add Meal Form -->
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3"><i class="bi bi-plus-circle"></i> Log Food</div>
                    <form id="dietForm" autocomplete="off">
                        <div class="mb-3">
                            <label class="form-label">Meal</label>
                            <select name="meal_type" class="form-select">
                                <option value="breakfast">🌅 Breakfast</option>
                                <option value="lunch">☀️ Lunch</option>
                                <option value="dinner" selected>🌙 Dinner</option>
                                <option value="snack">🍎 Snack</option>
                                <option value="pre_workout">⚡ Pre-Workout</option>
                                <option value="post_workout">💪 Post-Workout</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Food Item *</label>
                            <input type="text" name="food_name" class="form-control"
                                   placeholder="e.g. Chicken Breast, Rice…" required list="foodList">
                            <datalist id="foodList">
                                <option value="Chicken Breast (100g)"><option value="Brown Rice (100g)">
                                <option value="Oats (100g)"><option value="Eggs (2 whole)">
                                <option value="Greek Yogurt (150g)"><option value="Banana">
                                <option value="Whey Protein Shake"><option value="Sweet Potato (150g)">
                                <option value="Broccoli (100g)"><option value="Almonds (30g)">
                                <option value="Salmon (100g)"><option value="White Rice (100g)">
                                <option value="Whole Milk (250ml)"><option value="Bread (2 slices)">
                            </datalist>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quantity (g or ml)</label>
                            <input type="number" name="quantity_g" class="form-control" value="100" min="0" step="5">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Calories (kcal)</label>
                                <input type="number" name="calories" id="foodCalories"
                                       class="form-control" value="0" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Protein (g)</label>
                                <input type="number" name="protein_g" class="form-control" value="0" min="0" step="0.1">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Carbs (g)</label>
                                <input type="number" name="carbs_g" class="form-control" value="0" min="0" step="0.1">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Fat (g)</label>
                                <input type="number" name="fat_g" class="form-control" value="0" min="0" step="0.1">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="Optional notes">
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="dietSubmitBtn">
                            <i class="bi bi-plus-lg me-1"></i> Log Food
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Today's Meals List -->
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <div class="section-title mb-3"><i class="bi bi-egg-fried"></i> Today's Nutrition</div>
                    <!-- Summary -->
                    <div class="nutrition-summary mb-3" id="dietSummary">
                        <div class="nutrition-item calories rounded-ft">
                            <div class="value" id="dietTotalCal">0</div>
                            <div class="label">Calories</div>
                        </div>
                        <div class="nutrition-item protein rounded-ft">
                            <div class="value" id="dietTotalProtein">0g</div>
                            <div class="label">Protein</div>
                        </div>
                        <div class="nutrition-item carbs rounded-ft">
                            <div class="value" id="dietTotalCarbs">0g</div>
                            <div class="label">Carbs</div>
                        </div>
                        <div class="nutrition-item fat rounded-ft">
                            <div class="value" id="dietTotalFat">0g</div>
                            <div class="label">Fat</div>
                        </div>
                    </div>
                    <div id="mealList">
                        <div class="empty-state" style="padding:24px 0">
                            <div class="empty-state-icon"><i class="bi bi-egg-fried"></i></div>
                            <h4>No meals logged yet</h4>
                            <p>Track your first meal to see nutrition totals here.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB: BODY
     ═══════════════════════════════════════════════════════════ -->
<div class="tab-pane animate-fade-in" id="pane-body" style="display:none">
    <div class="row g-4 justify-content-center">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3"><i class="bi bi-person-fill"></i> Log Body Stats</div>
                    <form id="bodyForm">
                        <div class="mb-3">
                            <label class="form-label">Current Weight (kg) *</label>
                            <input type="number" name="weight_kg" id="bodyWeight" class="form-control"
                                   placeholder="e.g. 75.5" step="0.1" min="20" max="300">
                            <div class="mt-1 fs-xs text-muted-ft" id="weightChange">Enter weight to see change from last log</div>
                        </div>
                        <div class="divider"></div>
                        <p class="text-muted-ft fs-xs fw-600 text-uppercase mb-3" style="letter-spacing:0.5px">
                            Body Measurements (cm) — optional
                        </p>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label">Waist</label>
                                <input type="number" name="waist_cm" class="form-control" placeholder="cm" step="0.5" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Chest</label>
                                <input type="number" name="chest_cm" class="form-control" placeholder="cm" step="0.5" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Arms (avg)</label>
                                <input type="number" name="arms_cm" class="form-control" placeholder="cm" step="0.5" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Thighs (avg)</label>
                                <input type="number" name="thighs_cm" class="form-control" placeholder="cm" step="0.5" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Hips</label>
                                <input type="number" name="hips_cm" class="form-control" placeholder="cm" step="0.5" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Shoulders</label>
                                <input type="number" name="shoulders_cm" class="form-control" placeholder="cm" step="0.5" min="0">
                            </div>
                        </div>
                        <div class="mt-3 mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="How do you feel today?"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="bodySubmitBtn">
                            <i class="bi bi-save me-1"></i> Save Body Stats
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB: HYDRATION
     ═══════════════════════════════════════════════════════════ -->
<div class="tab-pane animate-fade-in" id="pane-hydration" style="display:none">
    <div class="row g-4 justify-content-center">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-4">
                        <i class="bi bi-droplet-fill" style="color:var(--accent)"></i> Water Intake
                    </div>

                    <!-- Current total -->
                    <div class="text-center mb-4">
                        <div style="font-size:3rem;font-weight:800;color:var(--accent)" id="waterTotal">0 L</div>
                        <div class="text-muted-ft fs-sm">of <?= WATER_GOAL_LITERS ?>L daily goal</div>
                        <div class="progress mt-3" style="height:12px;border-radius:99px">
                            <div class="progress-bar blue" id="waterProgressBar" style="width:0%"></div>
                        </div>
                    </div>

                    <!-- Quick add buttons -->
                    <div class="d-flex gap-2 flex-wrap mb-4 justify-content-center">
                        <?php foreach ([0.25, 0.33, 0.5, 0.75, 1.0] as $ml): ?>
                        <button class="btn btn-ghost quick-water" data-amount="<?= $ml ?>">
                            + <?= $ml ?>L
                        </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Custom amount -->
                    <form id="waterForm" class="d-flex gap-2">
                        <div class="flex-1">
                            <input type="number" name="amount_liters" class="form-control"
                                   placeholder="Custom amount (liters)" step="0.1" min="0.1" max="5">
                        </div>
                        <button type="submit" class="btn btn-accent">
                            <i class="bi bi-plus-lg"></i> Add
                        </button>
                    </form>

                    <!-- Log entries -->
                    <div class="mt-4" id="waterEntries"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB: SUPPLEMENTS
     ═══════════════════════════════════════════════════════════ -->
<div class="tab-pane animate-fade-in" id="pane-supps" style="display:none">
    <div class="row g-4 justify-content-center">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3"><i class="bi bi-capsule"></i> Supplement Tracker</div>

                    <!-- Common supplement chips -->
                    <p class="fs-xs text-muted-ft fw-600 mb-2 text-uppercase" style="letter-spacing:0.5px">Quick Add (tap to mark taken)</p>
                    <div class="d-flex flex-wrap gap-2 mb-4" id="suppChips">
                        <?php
                        $commonSupps = ['Creatine 5g', 'Whey Protein', 'Multivitamin', 'Omega-3', 'Vitamin D', 'Pre-Workout', 'BCAA', 'Magnesium', 'Zinc', 'Caffeine'];
                        foreach ($commonSupps as $s): ?>
                        <div class="supplement-chip" data-name="<?= htmlspecialchars($s) ?>">
                            <i class="bi bi-circle"></i>
                            <?= htmlspecialchars($s) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Custom supplement form -->
                    <form id="suppForm" class="d-flex gap-2 mb-4">
                        <input type="text" name="name" class="form-control" placeholder="Custom supplement…" required>
                        <button type="submit" class="btn btn-primary" style="white-space:nowrap">Add</button>
                    </form>

                    <!-- Today's supplements list -->
                    <div id="suppList">
                        <div class="empty-state" style="padding:20px 0">
                            <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-capsule"></i></div>
                            <p class="fs-sm" style="margin:0">No supplements logged today.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════
     TAB: NOTES
     ═══════════════════════════════════════════════════════════ -->
<div class="tab-pane animate-fade-in" id="pane-notes" style="display:none">
    <div class="row g-4 justify-content-center">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="section-title mb-3"><i class="bi bi-journal-text"></i> Daily Notes</div>
                    <form id="noteForm">
                        <div class="mb-3">
                            <label class="form-label">How was today?</label>
                            <textarea name="note" class="form-control" rows="6"
                                      placeholder="Energy levels, mood, sleep quality, any wins or struggles…" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" id="noteSubmitBtn">
                            <i class="bi bi-save me-1"></i> Save Note
                        </button>
                    </form>
                    <div class="mt-4" id="notesList"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/today.js"></script>
<?php layout_footer(); ?>
