<?php

declare(strict_types=1);

use CareerLog\Helpers\Flash;

$flashMessages = Flash::consume();
$activePage    = $activePage ?? 'dashboard';
$pageTitle     = $pageTitle ?? 'CareerLog';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — CareerLog</title>
    <script>
        (function () {
            var t = localStorage.getItem('careerlog_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=20261211" rel="stylesheet">
    <link href="assets/css/motion-primitives.css?v=20261211" rel="stylesheet">
</head>
<body>
<div class="cl-shell">
    <!-- Left Executive Slate Sidebar -->
    <aside class="cl-sidebar p-3">
        <a href="<?= e(url('dashboard')) ?>" class="d-flex align-items-center gap-2 text-decoration-none text-white px-2 py-2 mb-3">
            <span class="cl-brand-mark">CL</span>
            <div>
                <div class="fw-bold lh-1">CareerLog</div>
                <small class="text-white-50" style="font-size: 0.72rem;">MySQL 8.4 · Core PHP PDO</small>
            </div>
        </a>

        <nav class="d-flex flex-row flex-lg-column gap-1 overflow-auto pb-1 pb-lg-0 flex-nowrap">
            <a class="cl-nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('dashboard')) ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a class="cl-nav-link <?= $activePage === 'companies' ? 'active' : '' ?>" href="<?= e(url('companies')) ?>">
                <i class="bi bi-building"></i><span>Companies</span>
            </a>
            <a class="cl-nav-link <?= $activePage === 'jobs' ? 'active' : '' ?>" href="<?= e(url('jobs')) ?>">
                <i class="bi bi-card-checklist"></i><span>Jobs &amp; Skills</span>
            </a>
            <a class="cl-nav-link <?= $activePage === 'applications' ? 'active' : '' ?>" href="<?= e(url('applications')) ?>">
                <i class="bi bi-send-check"></i><span>Applications</span>
            </a>
            <a class="cl-nav-link <?= $activePage === 'interviews' ? 'active' : '' ?>" href="<?= e(url('interviews')) ?>">
                <i class="bi bi-calendar-event"></i><span>Interviews</span>
            </a>
            <a class="cl-nav-link <?= $activePage === 'analytics' ? 'active' : '' ?>" href="<?= e(url('analytics')) ?>">
                <i class="bi bi-graph-up-arrow"></i><span>SQL Analytics</span>
            </a>
        </nav>

        <div class="mt-auto pt-3 border-top border-secondary border-opacity-25 px-2 small text-white-50 d-none d-lg-block">
            <div class="fw-semibold text-white-75">KCGI Master Project 0</div>
            <div>M25W0516 · 3NF/BCNF</div>
        </div>
    </aside>

    <!-- Main Content Column -->
    <div class="cl-main">
        <header class="cl-topbar sticky-top px-4 py-2 d-flex justify-content-between align-items-center">
            <div class="small text-muted fw-medium">
                <i class="bi bi-database-check me-1 text-primary"></i>
                <code>careerlog_db</code> &middot; <?= e($pageTitle) ?>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= e(url('applications', ['action' => 'create'])) ?>" class="btn btn-primary btn-sm" data-mp-magnetic>
                    <i class="bi bi-plus-lg me-1"></i>New Application
                </a>
                <button id="themeToggleBtn" type="button" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1" title="Toggle Light/Dark theme">
                    <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
                    <span id="themeToggleLabel" class="d-none d-sm-inline">Dark</span>
                </button>
            </div>
        </header>

        <main class="container-fluid px-4 py-4 flex-grow-1">
            <?php foreach ($flashMessages as $msg): ?>
                <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show shadow-sm" role="alert" data-mp-inview>
                    <?= e($msg['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>

        <footer class="text-center text-muted small py-3 border-top bg-white">
            CareerLog &mdash; Database-Driven Job Application Tracking &amp; Analytics System &middot; Bappi Mir Mominur Rahaman (M25W0516)
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="assets/js/motion-primitives.js?v=20261211"></script>
<script src="assets/js/app.js?v=20261211"></script>
<script src="assets/js/charts.js?v=20261211"></script>
</body>
</html>
