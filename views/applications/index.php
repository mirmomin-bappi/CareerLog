<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Applications</h3>
        <small class="text-muted">Showing <?= count($result['rows']) ?> of <?= (int) $result['total'] ?> records via <code>vw_application_summary</code></small>
    </div>
    <a href="<?= e(url('applications', ['action' => 'create'])) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Application
    </a>
</div>

<form method="GET" class="card card-body shadow-sm mb-3">
    <input type="hidden" name="page" value="applications">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Keyword</label>
            <input type="text" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Company or job title">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Company</label>
            <select name="company_id" class="form-select">
                <option value="">All</option>
                <?php foreach ($companies as $c): ?>
                    <option value="<?= (int) $c['company_id'] ?>" <?= (int) $filters['company_id'] === (int) $c['company_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status_id" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= (int) $st['status_id'] ?>" <?= (int) $filters['status_id'] === (int) $st['status_id'] ? 'selected' : '' ?>><?= e($st['status_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Applied From</label>
            <input type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Applied To</label>
            <input type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-outline-primary">Go</button>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Position &amp; Company</th>
                    <th>Applied Date</th>
                    <th>Status</th>
                    <th>Source / Priority</th>
                    <th class="text-center">Interviews</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result['rows'] === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No applications found.</td></tr>
            <?php else: ?>
                <?php foreach ($result['rows'] as $a): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('applications', ['action' => 'show', 'id' => $a['application_id']])) ?>" class="fw-semibold text-decoration-none">
                                <?= e($a['job_title']) ?>
                            </a>
                            <div class="small text-muted"><?= e($a['company_name']) ?> &middot; <?= e($a['job_location']) ?></div>
                        </td>
                        <td class="small"><?= e($a['applied_date']) ?></td>
                        <td><span class="badge bg-<?= e($a['badge_color']) ?>"><?= e($a['status_name']) ?></span></td>
                        <td class="small">
                            <?= e($a['application_source']) ?><br>
                            <span class="badge bg-light text-dark border"><?= e($a['priority']) ?></span>
                        </td>
                        <td class="text-center"><span class="badge bg-secondary"><?= (int) $a['interview_count'] ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(url('applications', ['action' => 'show', 'id' => $a['application_id']])) ?>" class="btn btn-sm btn-outline-info">Timeline</a>
                            <a href="<?= e(url('applications', ['action' => 'edit', 'id' => $a['application_id']])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="<?= e(url('applications', ['action' => 'delete'])) ?>" class="d-inline" data-confirm="Delete this application and cascade-remove its history & interviews?">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="application_id" value="<?= (int) $a['application_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($result['pages'] > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <small class="text-muted">Page <?= (int) $result['page'] ?> of <?= (int) $result['pages'] ?></small>
            <div class="btn-group btn-group-sm">
                <?php if ($result['page'] > 1): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(url('applications', array_merge($filters, ['p' => $result['page'] - 1]))) ?>">Previous</a>
                <?php endif; ?>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(url('applications', array_merge($filters, ['p' => $result['page'] + 1]))) ?>">Next</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
