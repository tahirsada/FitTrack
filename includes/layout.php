<?php
/**
 * includes/layout.php — Shared Layout Component
 * -----------------------------------------------
 * Usage: call layout_header($pageTitle) at the top and layout_footer() at the bottom.
 * $activePage must be set before calling layout_header() so the nav highlights correctly.
 */

function layout_header(string $title, string $activePage = ''): void {
    $appName = APP_NAME;
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Personal Fitness Tracker — track workouts, diet, weight, and progress with AI coaching.">
    <title><?= htmlspecialchars($title) ?> — <?= $appName ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Custom CSS -->
    <link href="/gym/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- ── Mobile Overlay ─────────────────────────────────────────────────────── -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ── Sidebar ───────────────────────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-lightning-charge-fill"></i>
        </div>
        <span class="brand-name"><?= $appName ?></span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <?php
        $navItems = [
            ['href' => '/gym/index.php',     'icon' => 'bi-speedometer2',    'label' => 'Dashboard',        'key' => 'dashboard'],
            ['href' => '/gym/today.php',      'icon' => 'bi-plus-circle-fill','label' => "Today's Progress", 'key' => 'today'],
        ];
        foreach ($navItems as $item): ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= $activePage === $item['key'] ? 'active' : '' ?>">
            <i class="bi <?= $item['icon'] ?>"></i>
            <span><?= $item['label'] ?></span>
            <?php if ($item['key'] === 'today'): ?>
            <span class="nav-badge">+</span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>

        <div class="nav-section-label mt-3">Tracking</div>
        <?php
        $trackItems = [
            ['href' => '/gym/workouts.php',  'icon' => 'bi-activity',        'label' => 'Workouts',         'key' => 'workouts'],
            ['href' => '/gym/diet.php',       'icon' => 'bi-egg-fried',       'label' => 'Diet & Nutrition', 'key' => 'diet'],
            ['href' => '/gym/weight.php',     'icon' => 'bi-graph-up-arrow',  'label' => 'Weight & Body',    'key' => 'weight'],
            ['href' => '/gym/goals.php',      'icon' => 'bi-trophy-fill',     'label' => 'Goals',            'key' => 'goals'],
        ];
        foreach ($trackItems as $item): ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= $activePage === $item['key'] ? 'active' : '' ?>">
            <i class="bi <?= $item['icon'] ?>"></i>
            <span><?= $item['label'] ?></span>
        </a>
        <?php endforeach; ?>

        <div class="nav-section-label mt-3">Insights</div>
        <?php
        $insightItems = [
            ['href' => '/gym/analytics.php', 'icon' => 'bi-bar-chart-line-fill','label' => 'Analytics',     'key' => 'analytics'],
            ['href' => '/gym/ai_coach.php',  'icon' => 'bi-robot',           'label' => 'AI Coach',         'key' => 'ai_coach'],
        ];
        foreach ($insightItems as $item): ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= $activePage === $item['key'] ? 'active' : '' ?>">
            <i class="bi <?= $item['icon'] ?>"></i>
            <span><?= $item['label'] ?></span>
        </a>
        <?php endforeach; ?>

        <div class="nav-section-label mt-3">Account</div>
        <a href="/gym/profile.php" class="nav-item <?= $activePage === 'profile' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i>
            <span>Profile & Settings</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-footer-date" id="sidebarDate"></div>
        <small class="text-muted"><?= $appName ?> v<?= APP_VERSION ?></small>
    </div>
</aside>

<!-- ── Main Content Wrapper ──────────────────────────────────────────────── -->
<div class="main-wrapper" id="mainWrapper">

    <!-- Top Bar -->
    <header class="topbar">
        <button class="topbar-hamburger" id="sidebarToggle" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        <h1 class="topbar-title"><?= htmlspecialchars($title) ?></h1>
        <div class="topbar-actions">
            <span class="topbar-date d-none d-md-inline" id="topbarDate"></span>
            <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark/light mode" title="Toggle theme">
                <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
            </button>
            <a href="/gym/today.php" class="btn-log-quick" title="Log today's progress">
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
    </header>

    <!-- Page Content -->
    <main class="page-content">
    <?php
}

function layout_footer(): void {
    ?>
    </main><!-- /page-content -->
</div><!-- /main-wrapper -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Global App JS -->
<script src="/gym/assets/js/app.js"></script>

</body>
</html>
    <?php
}
