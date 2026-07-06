<?php
/**
 * weight.php — Weight & Body Measurements Tracker
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'weight';
layout_header('Weight & Body', $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">Weight & Body Tracker</h2>
        <p class="text-muted-ft fs-sm mb-0">Monitor weight trends and body measurements over time.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWeightModal">
            <i class="bi bi-plus-lg me-1"></i> Log Weight
        </button>
        <button class="btn btn-ghost" data-bs-toggle="modal" data-bs-target="#addMeasureModal">
            <i class="bi bi-rulers me-1"></i> Measurements
        </button>
    </div>
</div>

<!-- Stats ─────────────────────────────────────────────────── -->
<div class="row g-3 mb-4 animate-fade-in">
    <div class="col-6 col-lg-3">
        <div class="stat-card green">
            <div class="stat-icon green"><i class="bi bi-arrow-up-short"></i></div>
            <div class="stat-label">Starting</div>
            <div class="stat-value" id="wStart">—</div>
            <div class="stat-sub">kg</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card blue">
            <div class="stat-icon blue"><i class="bi bi-crosshair"></i></div>
            <div class="stat-label">Current</div>
            <div class="stat-value" id="wCurrent">—</div>
            <div class="stat-sub">kg</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card orange">
            <div class="stat-icon orange"><i class="bi bi-arrow-down-up"></i></div>
            <div class="stat-label">Total Change</div>
            <div class="stat-value" id="wChange">—</div>
            <div class="stat-sub">kg since start</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-graph-up-arrow"></i></div>
            <div class="stat-label">Entries</div>
            <div class="stat-value" id="wCount">—</div>
            <div class="stat-sub">logged</div>
        </div>
    </div>
</div>

<!-- Charts ─────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-body">
                <div class="section-header mb-3">
                    <div class="section-title"><i class="bi bi-graph-up-arrow"></i> Weight History</div>
                    <div class="section-tabs" style="padding:2px">
                        <button class="section-tab active" onclick="setWeightPeriod(30,this)">30d</button>
                        <button class="section-tab"        onclick="setWeightPeriod(60,this)">60d</button>
                        <button class="section-tab"        onclick="setWeightPeriod(0,this)">All</button>
                    </div>
                </div>
                <div class="chart-container" style="height:260px">
                    <canvas id="weightHistChart"></canvas>
                </div>
                <div id="weightHistEmpty" class="empty-state" style="display:none;padding:32px 0">
                    <div class="empty-state-icon"><i class="bi bi-graph-up"></i></div>
                    <p class="fs-sm" style="margin:0">Log weight to see your trend line.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-radar"></i> Measurements Radar</div>
                <div class="chart-container" style="height:240px">
                    <canvas id="measureRadar"></canvas>
                </div>
                <div id="radarEmpty" class="empty-state" style="display:none;padding:24px 0">
                    <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-rulers"></i></div>
                    <p class="fs-sm" style="margin:0">Log measurements to see radar chart.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Weight Log Table ─────────────────────────────────────── -->
<div class="card mb-3 animate-fade-in">
    <div class="card-body">
        <div class="section-title mb-3"><i class="bi bi-clock-history"></i> Weight Log</div>
        <div id="weightLogTable">
            <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
        </div>
    </div>
</div>

<!-- Measurements Table ───────────────────────────────────── -->
<div class="card animate-fade-in">
    <div class="card-body">
        <div class="section-title mb-3"><i class="bi bi-rulers"></i> Measurement History</div>
        <div id="measureTable">
            <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
        </div>
    </div>
</div>

<!-- Add Weight Modal ─────────────────────────────────────── -->
<div class="modal fade" id="addWeightModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Weight</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="weightForm">
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Weight (kg) *</label>
                        <input type="number" name="weight_kg" class="form-control" placeholder="e.g. 75.5"
                               step="0.1" min="20" max="300" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="saveWeightBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Measurements Modal ───────────────────────────────── -->
<div class="modal fade" id="addMeasureModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Measurements (cm)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="measureForm">
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label">Waist</label>
                            <input type="number" name="waist_cm" class="form-control" step="0.5" placeholder="cm"></div>
                        <div class="col-6"><label class="form-label">Chest</label>
                            <input type="number" name="chest_cm" class="form-control" step="0.5" placeholder="cm"></div>
                        <div class="col-6"><label class="form-label">Arms (avg)</label>
                            <input type="number" name="arms_cm" class="form-control" step="0.5" placeholder="cm"></div>
                        <div class="col-6"><label class="form-label">Thighs (avg)</label>
                            <input type="number" name="thighs_cm" class="form-control" step="0.5" placeholder="cm"></div>
                        <div class="col-6"><label class="form-label">Hips</label>
                            <input type="number" name="hips_cm" class="form-control" step="0.5" placeholder="cm"></div>
                        <div class="col-6"><label class="form-label">Shoulders</label>
                            <input type="number" name="shoulders_cm" class="form-control" step="0.5" placeholder="cm"></div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="saveMeasureBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/weight.js"></script>
<?php layout_footer(); ?>
