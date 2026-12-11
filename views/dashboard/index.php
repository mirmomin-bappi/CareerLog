<?php

declare(strict_types=1);

$statusLabels = array_column($statusBreakdown, 'status_name');
$statusCounts = array_map('intval', array_column($statusBreakdown, 'app_count'));
$funnelData   = [
    (int) ($funnel['total_applications'] ?? 0),
    (int) ($funnel['screened_count'] ?? 0),
    (int) ($funnel['interviewed_count'] ?? 0),
    (int) ($funnel['offer_count'] ?? 0),
];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-0 fw-bold" data-mp-text>CareerLog Dashboard</h3>
        <small class="text-muted">Live relational metrics powered by MySQL 8.4 Views, CTEs, and Triggers</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('applications', ['action' => 'create'])) ?>" class="btn btn-primary btn-sm" data-mp-magnetic>
            <i class="bi bi-plus-lg me-1"></i>New Application
        </a>
        <a href="<?= e(url('analytics')) ?>" class="btn btn-outline-primary btn-sm" data-mp-magnetic>
            <i class="bi bi-graph-up-arrow me-1"></i>Full SQL Analytics
        </a>
    </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card kpi-card mp-border-trail shadow-sm h-100" data-mp-spotlight>
            <div class="card-body">
                <div class="text-muted small text-uppercase">Total Applications</div>
                <div class="display-6 fw-bold text-primary" data-mp-number="<?= (int) ($kpis['total_applications'] ?? 0) ?>"><?= (int) ($kpis['total_applications'] ?? 0) ?></div>
                <div class="small text-muted"><?= (int) ($kpis['active_applications'] ?? 0) ?> currently active</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100" style="border-left-color:#10b981;" data-mp-spotlight>
            <div class="card-body">
                <div class="text-muted small text-uppercase">Offers Received</div>
                <div class="display-6 fw-bold text-success" data-mp-number="<?= (int) ($kpis['offers'] ?? 0) ?>"><?= (int) ($kpis['offers'] ?? 0) ?></div>
                <div class="small text-muted">Offer rate: <?= e($funnel['offer_rate_pct'] ?? '0') ?>%</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100" style="border-left-color:#f59e0b;" data-mp-spotlight>
            <div class="card-body">
                <div class="text-muted small text-uppercase">Upcoming Interviews</div>
                <div class="display-6 fw-bold text-warning" data-mp-number="<?= (int) ($kpis['upcoming_interviews'] ?? 0) ?>"><?= (int) ($kpis['upcoming_interviews'] ?? 0) ?></div>
                <div class="small text-muted">Interview rate: <?= e($funnel['interview_rate_pct'] ?? '0') ?>%</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100" style="border-left-color:#0ea5e9;" data-mp-spotlight>
            <div class="card-body">
                <div class="text-muted small text-uppercase">Companies &amp; Jobs</div>
                <div class="display-6 fw-bold text-info" data-mp-number="<?= (int) ($kpis['total_companies'] ?? 0) ?>"><?= (int) ($kpis['total_companies'] ?? 0) ?></div>
                <div class="small text-muted"><?= (int) ($kpis['total_jobs'] ?? 0) ?> tracked job roles</div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Status Distribution</div>
            <div class="card-body">
                <canvas id="statusDoughnutChart"
                        data-labels='<?= e(json_encode($statusLabels)) ?>'
                        data-values='<?= e(json_encode($statusCounts)) ?>'></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Recruitment Conversion Funnel (CTE on <code>application_status_history</code>)</span>
                <span class="badge bg-light text-dark border">AQ1</span>
            </div>
            <div class="card-body">
                <canvas id="funnelBarChart"
                        data-labels='["Applied","Screening","Interview","Offer"]'
                        data-values='<?= e(json_encode($funnelData)) ?>'></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tables Row -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Upcoming Interviews (<code>vw_upcoming_interviews</code>)</span>
                <a href="<?= e(url('interviews')) ?>" class="small text-decoration-none">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Company / Role</th>
                            <th>Type</th>
                            <th>Scheduled</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($upcomingInterviews === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3 small">No upcoming interviews scheduled.</td></tr>
                    <?php else: ?>
                        <?php foreach ($upcomingInterviews as $iv): ?>
                            <tr>
                                <td class="small">
                                    <div class="fw-semibold"><?= e($iv['company_name']) ?></div>
                                    <div class="text-muted"><?= e($iv['job_title']) ?></div>
                                </td>
                                <td><span class="badge bg-primary"><?= e($iv['interview_type']) ?></span></td>
                                <td class="small"><?= e($iv['scheduled_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Recent Applications (<code>vw_application_summary</code>)</span>
                <a href="<?= e(url('applications')) ?>" class="small text-decoration-none">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Position &amp; Company</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($recentApplications === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3 small">No applications recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentApplications as $a): ?>
                            <tr>
                                <td class="small">
                                    <a href="<?= e(url('applications', ['action' => 'show', 'id' => $a['application_id']])) ?>" class="fw-semibold text-decoration-none">
                                        <?= e($a['job_title']) ?>
                                    </a>
                                    <div class="text-muted"><?= e($a['company_name']) ?></div>
                                </td>
                                <td class="small"><?= e($a['applied_date']) ?></td>
                                <td><span class="badge bg-<?= e($a['badge_color']) ?>"><?= e($a['status_name']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
