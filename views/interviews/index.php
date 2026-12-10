<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Interviews</h3>
        <small class="text-muted">EERM Disjoint Specialization: <code>interviews</code> → <code>interview_technical_details</code> / <code>interview_hr_details</code></small>
    </div>
    <a href="<?= e(url('interviews', ['action' => 'create'])) ?>" class="btn btn-primary">
        <i class="bi bi-calendar-plus me-1"></i>Schedule Interview
    </a>
</div>

<form method="GET" class="card card-body shadow-sm mb-3">
    <input type="hidden" name="page" value="interviews">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Interview Type (EERM Discriminator)</label>
            <select name="type" class="form-select">
                <option value="">All Types</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Outcome</label>
            <select name="outcome" class="form-select">
                <option value="">All Outcomes</option>
                <?php foreach ($outcomes as $o): ?>
                    <option value="<?= e($o) ?>" <?= $filters['outcome'] === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            <a href="<?= e(url('interviews')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Company &amp; Role</th>
                    <th>Type / Round</th>
                    <th>Scheduled</th>
                    <th>Subtype Details</th>
                    <th>Outcome</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($interviews === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No interviews found.</td></tr>
            <?php else: ?>
                <?php foreach ($interviews as $iv): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($iv['company_name']) ?></div>
                            <div class="small text-muted"><?= e($iv['job_title']) ?></div>
                        </td>
                        <td class="small">
                            <span class="badge bg-<?= $iv['interview_type'] === 'TECHNICAL' ? 'primary' : ($iv['interview_type'] === 'HR' ? 'info text-dark' : 'purple') ?>">
                                <?= e($iv['interview_type']) ?>
                            </span>
                            <div class="text-muted mt-1">Round <?= (int) $iv['round_number'] ?> &middot; <?= e($iv['interview_mode']) ?></div>
                        </td>
                        <td class="small">
                            <?= e($iv['scheduled_at']) ?><br>
                            <span class="text-muted"><?= (int) $iv['duration_minutes'] ?> min</span>
                        </td>
                        <td class="small">
                            <?php if ($iv['interview_type'] === 'TECHNICAL'): ?>
                                <strong>Platform:</strong> <?= e($iv['coding_platform'] ?? '—') ?><br>
                                <strong>Topic:</strong> <?= e($iv['primary_topic'] ?? '—') ?>
                                <?= $iv['technical_score'] !== null ? ' · <strong>Score:</strong> ' . e($iv['technical_score']) . '/100' : '' ?>
                            <?php elseif ($iv['interview_type'] === 'HR'): ?>
                                <strong>Interviewer:</strong> <?= e($iv['interviewer_role'] ?? '—') ?><br>
                                <strong>Culture Fit:</strong> <?= $iv['culture_fit_rating'] !== null ? e($iv['culture_fit_rating']) . '/5' : '—' ?>
                            <?php else: ?>
                                <span class="text-muted">Supertype only (Final Round)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                                $oBadge = match ($iv['outcome']) {
                                    'Passed'    => 'success',
                                    'Failed'    => 'danger',
                                    'Scheduled' => 'warning text-dark',
                                    default     => 'secondary',
                                };
                            ?>
                            <span class="badge bg-<?= $oBadge ?>"><?= e($iv['outcome']) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(url('interviews', ['action' => 'edit', 'id' => $iv['interview_id']])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="<?= e(url('interviews', ['action' => 'delete'])) ?>" class="d-inline" data-confirm="Delete this interview record?">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="interview_id" value="<?= (int) $iv['interview_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
