<?php
/**
 * profile.php — Profile & Settings Page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'profile';
$profile    = get_profile();
layout_header('Profile & Settings', $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">Profile & Settings</h2>
        <p class="text-muted-ft fs-sm mb-0">Configure your profile to get accurate calorie calculations.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Profile Form -->
    <div class="col-12 col-lg-7">
        <div class="card animate-fade-in">
            <div class="card-body">
                <div class="section-title mb-4"><i class="bi bi-person-fill"></i> Your Profile</div>
                <form id="profileForm">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?= htmlspecialchars($profile['name'] ?? 'User') ?>">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Age</label>
                            <input type="number" name="age" class="form-control"
                                   value="<?= $profile['age'] ?? 25 ?>" min="10" max="100">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="male"   <?= ($profile['gender']??'male')==='male'  ?'selected':'' ?>>Male</option>
                                <option value="female" <?= ($profile['gender']??'')==='female' ?'selected':'' ?>>Female</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Height (cm)</label>
                            <input type="number" name="height_cm" class="form-control"
                                   value="<?= $profile['height_cm'] ?? 175 ?>" step="0.5" min="100" max="250">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Current Weight (kg)</label>
                            <input type="number" name="weight_kg" class="form-control" id="profileWeight"
                                   value="<?= $profile['weight_kg'] ?? 75 ?>" step="0.1" min="20" max="300">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Protein (g/day)</label>
                            <input type="number" name="protein_target_g" class="form-control"
                                   value="<?= $profile['protein_target_g'] ?? 150 ?>"
                                   min="0" placeholder="Auto">
                            <div class="mt-1 fs-xs text-muted-ft">0 = auto (2g/kg)</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Carbs (g/day)</label>
                            <input type="number" name="carb_target_g" class="form-control"
                                   value="<?= ($profile['carb_target_set'] ?? 0) ?>"
                                   min="0" placeholder="Auto">
                            <div class="mt-1 fs-xs text-muted-ft">0 = auto (45% kcal)</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label">Fat (g/day)</label>
                            <input type="number" name="fat_target_g" class="form-control"
                                   value="<?= ($profile['fat_target_set'] ?? 0) ?>"
                                   min="0" placeholder="Auto">
                            <div class="mt-1 fs-xs text-muted-ft">0 = auto (25% kcal)</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Activity Level</label>
                            <select name="activity_level" class="form-select" id="activityLevel">
                                <option value="sedentary"  <?= ($profile['activity_level']??'')==='sedentary'  ?'selected':'' ?>>Sedentary (desk job, no exercise)</option>
                                <option value="lightly"    <?= ($profile['activity_level']??'')==='lightly'    ?'selected':'' ?>>Lightly Active (1–3 days/week)</option>
                                <option value="moderately" <?= ($profile['activity_level']??'moderately')==='moderately' ?'selected':'' ?>>Moderately Active (3–5 days/week)</option>
                                <option value="very"       <?= ($profile['activity_level']??'')==='very'       ?'selected':'' ?>>Very Active (6–7 days/week)</option>
                                <option value="super"      <?= ($profile['activity_level']??'')==='super'      ?'selected':'' ?>>Super Active (2× daily / physical job)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Primary Goal</label>
                            <div class="row g-2" id="goalSelector">
                                <?php
                                $goals = [
                                    'fat_loss'    => ['icon' => 'bi-arrow-down-circle-fill', 'label' => 'Fat Loss',     'desc' => '500 kcal deficit'],
                                    'maintenance' => ['icon' => 'bi-dash-circle-fill',        'label' => 'Maintenance',  'desc' => 'Match TDEE'],
                                    'muscle_gain' => ['icon' => 'bi-arrow-up-circle-fill',    'label' => 'Muscle Gain',  'desc' => '300 kcal surplus'],
                                ];
                                foreach ($goals as $key => $g):
                                    $active = ($profile['goal'] ?? 'maintenance') === $key;
                                ?>
                                <div class="col-4">
                                    <input type="radio" name="goal" value="<?= $key ?>" id="goal_<?= $key ?>"
                                           class="d-none" <?= $active ? 'checked' : '' ?>>
                                    <label for="goal_<?= $key ?>" class="goal-select-card text-center p-3 rounded-ft border <?= $active ? 'active' : '' ?>"
                                           style="cursor:pointer;border-color:var(--border)!important;display:block;transition:all 0.2s">
                                        <i class="bi <?= $g['icon'] ?>" style="font-size:1.4rem;color:var(--primary)"></i>
                                        <div class="fw-700 fs-sm mt-1"><?= $g['label'] ?></div>
                                        <div class="fs-xs text-muted-ft"><?= $g['desc'] ?></div>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn">
                            <i class="bi bi-save me-1"></i> Save Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Calculated Stats Sidebar -->
    <div class="col-12 col-lg-5">
        <!-- Calorie Calculations -->
        <div class="card mb-3 animate-fade-in">
            <div class="card-body">
                <div class="section-title mb-3">
                    <i class="bi bi-calculator"></i> Your Numbers
                </div>
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-sm text-muted-ft">BMR (Mifflin–St Jeor)</span>
                        <span class="fw-700 text-primary" id="calcBmr"><?= $profile['bmr'] ?? '—' ?> kcal</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-sm text-muted-ft">TDEE (BMR × activity)</span>
                        <span class="fw-700 text-accent" id="calcTdee"><?= $profile['tdee'] ?? '—' ?> kcal</span>
                    </div>
                    <div class="divider" style="margin:4px 0"></div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-sm fw-600">Daily Calorie Target</span>
                        <span class="fw-800 text-primary fs-sm" id="calcTarget"><?= $profile['calorie_target'] ?? '—' ?> kcal</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-sm text-muted-ft">Protein Target</span>
                        <span class="fw-700" id="calcProtein"><?= $profile['protein_target_g'] ?? '—' ?> g</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-sm text-muted-ft">Carb Target</span>
                        <span class="fw-700" id="calcCarb"><?= $profile['carb_target_g'] ?? '—' ?> g</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-sm text-muted-ft">Fat Target</span>
                        <span class="fw-700" id="calcFat"><?= $profile['fat_target_g'] ?? '—' ?> g</span>
                    </div>
                </div>

                <div class="alert alert-info mt-3 fs-xs" style="margin:0">
                    <i class="bi bi-info-circle me-1"></i>
                    These update automatically when you save your profile. BMR uses the Mifflin–St Jeor equation.
                </div>
            </div>
        </div>

        <!-- App Info -->
        <div class="card animate-fade-in">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-gear-fill"></i> App Info</div>
                <div class="d-flex flex-column gap-2 fs-sm">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">App Name</span>
                        <span class="fw-600"><?= APP_NAME ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">Version</span>
                        <span class="fw-600"><?= APP_VERSION ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">Database</span>
                        <span class="fw-600">SQLite (local)</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">AI Provider</span>
                        <span class="fw-600 text-capitalize"><?= ai_provider() ?? 'Manual mode' ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">AI Model</span>
                        <span class="fw-600"><?= htmlspecialchars(ai_model_label()) ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">AI Key</span>
                        <?php if (!ai_configured()): ?>
                        <span class="badge-pill badge-orange">Not configured</span>
                        <?php else: ?>
                        <span class="badge-pill badge-green">✓ Configured</span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted-ft">Water Goal</span>
                        <span class="fw-600"><?= WATER_GOAL_LITERS ?> L/day</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Management -->
        <div class="card mt-3 animate-fade-in">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-database-fill"></i> Data &amp; Backup</div>
                <p class="fs-xs text-muted-ft">Download a full JSON backup of all your data, or restore from a previous backup.</p>
                <div class="d-flex flex-column gap-2">
                    <a href="<?= base_url() ?>/api/export.php" class="btn btn-ghost btn-sm">
                        <i class="bi bi-download me-1"></i> Export Backup (.json)
                    </a>
                    <input type="file" id="importFile" accept="application/json,.json" class="d-none">
                    <button class="btn btn-ghost btn-sm" id="importBtn">
                        <i class="bi bi-upload me-1"></i> Restore from Backup
                    </button>
                </div>
                <div class="alert alert-warning mt-3 fs-xs" style="margin:0">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Restoring <strong>replaces all current data</strong>. Export a backup first.
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.goal-select-card.active,
.goal-select-card:hover {
    border-color: var(--primary) !important;
    background: var(--primary-subtle);
}
</style>

<script>
// Goal selector styling
document.querySelectorAll('input[name=goal]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.goal-select-card').forEach(l => l.classList.remove('active'));
        radio.nextElementSibling.classList.add('active');
    });
});

document.getElementById('profileForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn  = document.getElementById('saveProfileBtn');
    const data = Object.fromEntries(new FormData(e.target));
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
    try {
        const res = await API.post('/api/profile.php', data);
        if (res.success) {
            Toast.show('Profile saved! Your calorie targets have been updated. ✅');
            document.getElementById('calcBmr').textContent     = res.bmr + ' kcal';
            document.getElementById('calcTdee').textContent    = res.tdee + ' kcal';
            document.getElementById('calcTarget').textContent  = res.calorie_target + ' kcal';
            document.getElementById('calcProtein').textContent = res.protein_target_g + ' g';
            document.getElementById('calcCarb').textContent    = res.carb_target_g + ' g';
            document.getElementById('calcFat').textContent     = res.fat_target_g + ' g';
        }
    } catch {
        Toast.show('Failed to save profile.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-save me-1"></i> Save Profile';
    }
});

// ── Data: Restore from backup ──────────────────────────────────────────────
const importBtn  = document.getElementById('importBtn');
const importFile = document.getElementById('importFile');
importBtn?.addEventListener('click', () => importFile.click());
importFile?.addEventListener('change', async () => {
    const file = importFile.files[0];
    if (!file) return;
    if (!confirm('Restore from this backup? This REPLACES all current data.')) {
        importFile.value = '';
        return;
    }
    try {
        const text   = await file.text();
        const backup = JSON.parse(text);
        const res    = await API.post('/api/import.php', backup);
        if (res.success) {
            Toast.show('Backup restored! Reloading… ♻️');
            setTimeout(() => location.reload(), 1200);
        }
    } catch (err) {
        Toast.show('Restore failed: ' + (err.message || 'invalid file'), 'error');
    } finally {
        importFile.value = '';
    }
});
</script>

<?php layout_footer(); ?>
