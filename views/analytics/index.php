<?php

declare(strict_types=1);

$months      = array_column($monthlyTrends, 'app_month');
$monthApps   = array_map('intval', array_column($monthlyTrends, 'monthly_applications'));
$cumApps     = array_map('intval', array_column($monthlyTrends, 'cumulative_applications'));
$skillLabels = array_column($topSkills, 'skill_name');
$skillCounts = array_map('intval', array_column($topSkills, 'jobs_requiring_skill'));
?>
<div class="mb-4">
    <h3 class="mb-0 fw-bold">Advanced SQL Analytics &amp; Reporting</h3>
    <small class="text-muted">Powered directly by CTEs, Window Functions (<code>SUM() OVER</code>, <code>DENSE_RANK()</code>), Correlated Subqueries, M:N Joins, and EERM Subtype Queries (<code>AQ1</code>–<code>AQ6</code>)</small>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Monthly Applications &amp; Cumulative Running Total</span>
                <span class="badge bg-light text-dark border">AQ2 · Window Function</span>
            </div>
            <div class="card-body">
                <canvas id="monthlyTrendChart"
                        data-labels='<?= e(json_encode($months)) ?>'
                        data-monthly='<?= e(json_encode($monthApps)) ?>'
                        data-cumulative='<?= e(json_encode($cumApps)) ?>'></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Top In-Demand Skills (M:N <code>job_skills</code>)</span>
                <span class="badge bg-light text-dark border">AQ5 · M:N Aggregation</span>
            </div>
            <div class="card-body">
                <canvas id="topSkillsChart"
                        data-labels='<?= e(json_encode($skillLabels)) ?>'
                        data-values='<?= e(json_encode($skillCounts)) ?>'></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Top Companies Ranked by Interview Rate</span>
                <span class="badge bg-light text-dark border">AQ3 · DENSE_RANK()</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rank</th>
                            <th>Company</th>
                            <th>Industry</th>
                            <th class="text-center">Apps</th>
                            <th class="text-end">Interview Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($topCompanies === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3 small">Not enough data yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topCompanies as $row): ?>
                            <tr>
                                <td class="fw-bold">#<?= (int) $row['company_rank'] ?></td>
                                <td><?= e($row['company_name']) ?></td>
                                <td class="small text-muted"><?= e($row['industry']) ?></td>
                                <td class="text-center"><?= (int) $row['total_apps'] ?></td>
                                <td class="text-end fw-semibold"><?= e($row['interview_conversion_pct']) ?>%</td>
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
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Average Days to First Interview by Industry</span>
                <span class="badge bg-light text-dark border">AQ4 · Subquery</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Industry</th>
                            <th class="text-center">Interviewed</th>
                            <th class="text-end">Avg Days</th>
                            <th class="text-end">Fastest / Slowest</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($daysToInterview === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3 small">No interview response data yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daysToInterview as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['industry']) ?></td>
                                <td class="text-center"><?= (int) $row['interviewed_applications'] ?></td>
                                <td class="text-end fw-bold"><?= e($row['avg_days_to_first_interview']) ?> d</td>
                                <td class="text-end small text-muted"><?= (int) $row['fastest_response_days'] ?>d / <?= (int) $row['slowest_response_days'] ?>d</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between">
        <span>Technical vs. HR Interview Outcome Summary (EERM Subtypes)</span>
        <span class="badge bg-light text-dark border">AQ6 · Supertype/Subtype Join</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Interview Type</th>
                    <th class="text-center">Total</th>
                    <th class="text-center">Passed</th>
                    <th class="text-end">Pass Rate</th>
                    <th class="text-end">Avg Technical Score (/100)</th>
                    <th class="text-end">Avg HR Culture Rating (/5)</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($interviewSubtypes === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-3 small">No interview records yet.</td></tr>
            <?php else: ?>
                <?php foreach ($interviewSubtypes as $row): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($row['interview_type']) ?></td>
                        <td class="text-center"><?= (int) $row['total_interviews'] ?></td>
                        <td class="text-center"><?= (int) $row['passed_count'] ?></td>
                        <td class="text-end"><?= e($row['pass_rate_pct']) ?>%</td>
                        <td class="text-end"><?= $row['avg_technical_score'] !== null ? e($row['avg_technical_score']) : '—' ?></td>
                        <td class="text-end"><?= $row['avg_hr_culture_rating'] !== null ? e($row['avg_hr_culture_rating']) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
