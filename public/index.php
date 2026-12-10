<?php

declare(strict_types=1);

/**
 * CareerLog Front Controller (Entry Point for Laravel Herd: http://careerlog.test)
 * Routes requests to Controllers, enforces CSRF on POST requests,
 * and translates MySQL integrity constraint exceptions into friendly flash alerts.
 */

require_once dirname(__DIR__) . '/config/app.php';

// Standard HTTP security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

use CareerLog\Controllers\AnalyticsController;
use CareerLog\Controllers\ApplicationController;
use CareerLog\Controllers\CompanyController;
use CareerLog\Controllers\DashboardController;
use CareerLog\Controllers\InterviewController;
use CareerLog\Controllers\JobController;
use CareerLog\Helpers\Csrf;
use CareerLog\Helpers\Flash;

$page   = $_GET['page']   ?? 'dashboard';
$action = $_GET['action'] ?? 'index';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Enforce CSRF token validation on all state-changing POST requests
if ($method === 'POST') {
    $token = $_POST['_csrf_token'] ?? null;
    if (!Csrf::verify(is_string($token) ? $token : null)) {
        Flash::set('danger', 'Security check failed (invalid or expired CSRF token). Please try again.');
        redirect(url($page));
    }
}

try {
    match ($page) {
        'dashboard'    => (new DashboardController())->handle($action, $method),
        'companies'    => (new CompanyController())->handle($action, $method),
        'jobs'         => (new JobController())->handle($action, $method),
        'applications' => (new ApplicationController())->handle($action, $method),
        'interviews'   => (new InterviewController())->handle($action, $method),
        'analytics'    => (new AnalyticsController())->handle($action, $method),
        default        => (new DashboardController())->handle('index', 'GET'),
    };
} catch (PDOException $e) {
    $sqlState = (string) $e->getCode();
    $msg = $e->getMessage();

    if ($sqlState === '23000') {
        if (str_contains($msg, '1451') || str_contains($msg, 'RESTRICT')) {
            Flash::set('warning', 'Action blocked by database integrity constraint (ON DELETE RESTRICT): this record still has linked child records.');
        } elseif (str_contains($msg, '1062') || str_contains($msg, 'Duplicate')) {
            Flash::set('warning', 'Duplicate entry rejected by UNIQUE constraint: a matching record already exists.');
        } else {
            Flash::set('danger', 'Database integrity constraint violation: ' . $msg);
        }
        redirect(url($page));
    }

    if ($sqlState === '45000' || str_contains($msg, '3819')) {
        Flash::set('warning', 'Database rule rejected this operation: ' . $msg);
        redirect(url($page));
    }

    http_response_code(500);
    echo '<div style="font-family:system-ui;max-width:720px;margin:3rem auto;padding:2rem;border:1px solid #dc3545;border-radius:8px;">';
    echo '<h2 style="color:#dc3545;">Database Connection / Query Error</h2>';
    echo '<p>Please ensure MySQL 8.4 is running and your <code>.env</code> credentials are configured correctly.</p>';
    if (strtolower((string) env('APP_DEBUG', 'true')) === 'true') {
        echo '<pre style="background:#f8f9fa;padding:1rem;overflow:auto;">' . e($msg) . '</pre>';
    }
    echo '</div>';
}
