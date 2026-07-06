<?php
/**
 * diet.php — Diet Tracker Page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'diet';
layout_header('Diet & Nutrition', $activePage);
$profile = get_profile();
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">Diet & Nutrition</h2>
        <p class="text-muted-ft fs-sm mb-0">Track meals, calories, and macros.</p>
    </div>
    <div class="d-flex gap-2">
        <input type="date" id="dietDate" class="form-control" style="width:160px" value="<?= date('Y-m-d') ?>">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFoodModal">
            <i class="bi bi-plus-lg me-1"></i> Log Food
        </button>
    </div>
</div>

<!-- ── Daily Summary Cards ───────────────────────────────── -->
<div class="row g-3 mb-4 animate-fade-in">
    <div class="col-6 col-lg-3">
        <div class="stat-card green">
            <div class="stat-icon green"><i class="bi bi-fire"></i></div>
            <div class="stat-label">Calories</div>
            <div class="stat-value" id="dCalories">—</div>
            <div class="stat-sub" id="dCalSub">of <?= $profile['calorie_target'] ?> target</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card blue">
            <div class="stat-icon blue"><i class="bi bi-egg-fried"></i></div>
            <div class="stat-label">Protein</div>
            <div class="stat-value" id="dProtein">—</div>
            <div class="stat-sub">of <?= $profile['protein_target_g'] ?>g target</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card orange">
            <div class="stat-icon orange"><i class="bi bi-flower1"></i></div>
            <div class="stat-label">Carbs</div>
            <div class="stat-value" id="dCarbs">—</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-droplet-half"></i></div>
            <div class="stat-label">Fat</div>
            <div class="stat-value" id="dFat">—</div>
        </div>
    </div>
</div>

<!-- ── Progress Bars ─────────────────────────────────────── -->
<div class="card mb-4 animate-fade-in">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <div class="d-flex justify-content-between mb-1">
                    <span class="fs-xs fw-600 text-muted-ft">Calories</span>
                    <span class="fs-xs fw-600" id="calPctLabel">0 / <?= $profile['calorie_target'] ?> kcal</span>
                </div>
                <div class="progress" style="height:10px">
                    <div class="progress-bar" id="calPctBar" style="width:0%"></div>
                </div>
            </div>
            <div class="col-4">
                <div class="d-flex justify-content-between mb-1">
                    <span class="fs-xs fw-600 text-muted-ft">Protein</span>
                    <span class="fs-xs" id="protPctLabel">0 / <?= $profile['protein_target_g'] ?>g</span>
                </div>
                <div class="progress" style="height:6px">
                    <div class="progress-bar" id="protPctBar" style="width:0%"></div>
                </div>
            </div>
            <div class="col-4">
                <div class="d-flex justify-content-between mb-1">
                    <span class="fs-xs fw-600 text-muted-ft">Carbs</span>
                    <span class="fs-xs" id="carbPctLabel">0 / <?= $profile['carb_target_g'] ?>g</span>
                </div>
                <div class="progress" style="height:6px">
                    <div class="progress-bar blue" id="carbPctBar" style="width:0%"></div>
                </div>
            </div>
            <div class="col-4">
                <div class="d-flex justify-content-between mb-1">
                    <span class="fs-xs fw-600 text-muted-ft">Fat</span>
                    <span class="fs-xs" id="fatPctLabel">0 / <?= $profile['fat_target_g'] ?>g</span>
                </div>
                <div class="progress" style="height:6px">
                    <div class="progress-bar orange" id="fatPctBar" style="width:0%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Meals List ────────────────────────────────────────── -->
<div class="card animate-fade-in">
    <div class="card-body">
        <div class="section-title mb-3"><i class="bi bi-list-ul"></i> Today's Meals</div>
        <div id="dietMealList">
            <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
        </div>
    </div>
</div>

<!-- ── Weekly Calorie Chart ───────────────────────────────── -->
<div class="card mt-3 animate-fade-in">
    <div class="card-body">
        <div class="section-title mb-3"><i class="bi bi-graph-up"></i> Calorie History (14 days)</div>
        <div class="chart-container" style="height:220px">
            <canvas id="dietCalChart"></canvas>
        </div>
    </div>
</div>

<!-- ── Add Food Modal ────────────────────────────────────── -->
<div class="modal fade" id="addFoodModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Food</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="modalFoodForm">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" id="foodDate" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Meal Type</label>
                            <select name="meal_type" class="form-select">
                                <option value="breakfast">Breakfast</option>
                                <option value="lunch">Lunch</option>
                                <option value="dinner" selected>Dinner</option>
                                <option value="snack">Snack</option>
                                <option value="pre_workout">Pre-Workout</option>
                                <option value="post_workout">Post-Workout</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3 mb-3">
                        <label class="form-label">Food Item *</label>
                        <input type="text" name="food_name" class="form-control" required
                               placeholder="e.g. Chicken Breast" list="foodList2">
                        <datalist id="foodList2">
                            <option value="Chicken Breast (100g)"><option value="Brown Rice (100g)">
                            <option value="Oats (100g)"><option value="Eggs"><option value="Greek Yogurt">
                            <option value="Whey Protein"><option value="Sweet Potato"><option value="Broccoli">
                        </datalist>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Quantity (g)</label>
                            <input type="number" name="quantity_g" class="form-control" value="100" min="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Calories *</label>
                            <input type="number" name="calories" class="form-control" value="0" min="0" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label">Protein (g)</label>
                            <input type="number" name="protein_g" class="form-control" value="0" step="0.1">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Carbs (g)</label>
                            <input type="number" name="carbs_g" class="form-control" value="0" step="0.1">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Fat (g)</label>
                            <input type="number" name="fat_g" class="form-control" value="0" step="0.1">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="saveFoodBtn">Log Food</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/diet.js"></script>
<?php layout_footer(); ?>
