<?php

declare(strict_types=1);

use CareerLog\Helpers\Flash;

$flashMessages = Flash::consume();
$activePage    = $activePage ?? 'dashboard';
$pageTitle     = $pageTitle ?? 'CareerLog';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — CareerLog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-navy shadow-sm sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(url('dashboard')) ?>">
            <i class="bi bi-briefcase-fill text-info"></i>
            <span>CareerLog</span>
            <span class="badge bg-info text-dark fw-normal ms-1 small">MySQL 8.4</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'dashboard' ? 'active fw-semibold' : '' ?>" href="<?= e(url('dashboard')) ?>">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'companies' ? 'active fw-semibold' : '' ?>" href="<?= e(url('companies')) ?>">
                        <i class="bi bi-building me-1"></i>Companies
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'jobs' ? 'active fw-semibold' : '' ?>" href="<?= e(url('jobs')) ?>">
                        <i class="bi bi-card-checklist me-1"></i>Jobs &amp; Skills
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'applications' ? 'active fw-semibold' : '' ?>" href="<?= e(url('applications')) ?>">
                        <i class="bi bi-send-check me-1"></i>Applications
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'interviews' ? 'active fw-semibold' : '' ?>" href="<?= e(url('interviews')) ?>">
                        <i class="bi bi-calendar-event me-1"></i>Interviews
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'analytics' ? 'active fw-semibold' : '' ?>" href="<?= e(url('analytics')) ?>">
                        <i class="bi bi-graph-up-arrow me-1"></i>SQL Analytics
                    </a>
                </li>
            </ul>
            <span class="navbar-text small text-white-50 d-none d-xl-inline">
                KCGI Master Project 0 &middot; Core PHP PDO
            </span>
        </div>
    </div>
</nav>

<main class="container-fluid px-4 py-4">
    <?php foreach ($flashMessages as $msg): ?>
        <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= e($msg['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="text-center text-muted small py-3 border-top bg-white mt-4">
    CareerLog &mdash; Database-Driven Job Application Tracking &amp; Analytics System &middot; Bappi Mir Mominur Rahaman (M25W0516)
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/charts.js"></script>
</body>
</html>
