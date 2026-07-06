<?php
/**
 * goals.php — Goals Tracker Page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'goals';
layout_header('Goals', $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">Goals</h2>
        <p class="text-muted-ft fs-sm mb-0">Set targets, track progress, celebrate wins.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGoalModal">
        <i class="bi bi-plus-lg me-1"></i> New Goal
    </button>
</div>

<!-- Section Tabs -->
<div class="section-tabs mb-4 animate-fade-in">
    <button class="section-tab active" data-gstatus="active">Active</button>
    <button class="section-tab"        data-gstatus="achieved">Achieved 🏆</button>
    <button class="section-tab"        data-gstatus="abandoned">Abandoned</button>
    <button class="section-tab"        data-gstatus="all">All</button>
</div>

<!-- Goals Grid -->
<div id="goalsGrid" class="row g-3 animate-fade-in">
    <div class="col-12 text-center py-5">
        <div class="spinner-border text-primary"></div>
    </div>
</div>

<!-- Add Goal Modal -->
<div class="modal fade" id="addGoalModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Set a New Goal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="goalForm">
                    <div class="mb-3">
                        <label class="form-label">Goal Title *</label>
                        <input type="text" name="title" class="form-control" required
                               placeholder="e.g. Reach 75 kg, Workout 5x/week…">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Goal Type</label>
                            <select name="type" class="form-select">
                                <option value="weight">Weight (kg)</option>
                                <option value="workout_freq">Workout Frequency (days/week)</option>
                                <option value="calorie">Calorie (kcal/day)</option>
                                <option value="measurement">Measurement (cm)</option>
                                <option value="custom">Custom</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Unit</label>
                            <input type="text" name="unit" class="form-control" placeholder="kg, days, cm…">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Current Value</label>
                            <input type="number" name="current_value" class="form-control" value="0" step="0.1">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Target Value *</label>
                            <input type="number" name="target_value" class="form-control" value="0" step="0.1" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deadline (optional)</label>
                        <input type="date" name="deadline" class="form-control"
                               min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"
                                  placeholder="Why is this goal important to you?"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="saveGoalBtn">Save Goal</button>
            </div>
        </div>
    </div>
</div>

<!-- Update Progress Modal -->
<div class="modal fade" id="updateGoalModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="updateGoalTitle" class="fw-600 mb-3 text-primary"></div>
                <input type="hidden" id="updateGoalId">
                <div class="mb-3">
                    <label class="form-label">Current Value</label>
                    <input type="number" id="updateGoalValue" class="form-control" step="0.1">
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select id="updateGoalStatus" class="form-select">
                        <option value="active">Active</option>
                        <option value="achieved">Achieved 🏆</option>
                        <option value="abandoned">Abandoned</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" id="saveProgressBtn">Update</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/goals.js"></script>
<?php layout_footer(); ?>
