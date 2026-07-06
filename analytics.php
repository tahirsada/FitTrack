<?php
/**
 * analytics.php — Progress Analytics Page
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/layout.php';

$activePage = 'analytics';
layout_header('Progress Analytics', $activePage);
?>

<div class="section-header animate-fade-in">
    <div>
        <h2 class="fw-800" style="font-size:1.4rem">Progress Analytics</h2>
        <p class="text-muted-ft fs-sm mb-0">Weekly & monthly summaries with plain-language insights.</p>
    </div>
    <div class="section-tabs">
        <button class="section-tab active" data-period="weekly">Weekly</button>
        <button class="section-tab"        data-period="monthly">Monthly</button>
    </div>
</div>

<!-- Recommendations ────────────────────────────────────────── -->
<div id="recsSection" class="mb-4 animate-fade-in">
    <div class="section-title mb-3">
        <i class="bi bi-lightbulb-fill" style="color:var(--warning)"></i> Personalized Insights
    </div>
    <div id="recsList" class="d-flex flex-column gap-2">
        <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
    </div>
</div>

<!-- Charts Row ──────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-bar-chart-fill"></i> <span id="calChartTitle">Weekly Avg Calories</span></div>
                <div class="chart-container" style="height:240px">
                    <canvas id="analyticsCalChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card">
            <div class="card-body">
                <div class="section-title mb-3"><i class="bi bi-calendar-check-fill"></i> <span id="workoutChartTitle">Workout Days</span></div>
                <div class="chart-container" style="height:240px">
                    <canvas id="analyticsWorkoutChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Summary Table ───────────────────────────────────────────── -->
<div class="card animate-fade-in">
    <div class="card-body">
        <div class="section-title mb-3"><i class="bi bi-table"></i> Detailed Summary</div>
        <div id="analyticsSummaryTable">
            <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
        </div>
    </div>
</div>

<script src="<?= base_url() ?>/assets/js/analytics.js"></script>
<?php layout_footer(); ?>
