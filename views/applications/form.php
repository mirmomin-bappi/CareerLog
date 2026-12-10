<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;

$isEdit = !empty($application['application_id']);
$actionUrl = url('applications', ['action' => $isEdit ? 'update' : 'store']);
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold"><?= e($pageTitle) ?></h3>
            <a href="<?= e(url('applications')) ?>" class="btn btn-outline-secondary btn-sm">Back to Applications</a>
        </div>

        <form method="POST" action="<?= e($actionUrl) ?>" class="card card-body shadow-sm">
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="application_id" value="<?= (int) $application['application_id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Job Position *</label>
                    <select name="job_id" class="form-select" required>
                        <option value="">Select job position...</option>
                        <?php foreach ($jobs as $j): ?>
                            <option value="<?= (int) $j['job_id'] ?>" <?= (int) ($application['job_id'] ?? 0) === (int) $j['job_id'] ? 'selected' : '' ?>>
                                <?= e($j['company_name']) ?> — <?= e($j['title']) ?> (<?= e($j['location']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Applied Date *</label>
                    <input type="date" name="applied_date" class="form-control" required value="<?= e($application['applied_date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Source</label>
                    <select name="application_source" class="form-select">
                        <?php foreach ($sources as $src): ?>
                            <option value="<?= e($src) ?>" <?= ($application['application_source'] ?? 'Company Portal') === $src ? 'selected' : '' ?>><?= e($src) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Priority</label>
                    <select name="priority" class="form-select">
                        <?php foreach ($priorities as $pr): ?>
                            <option value="<?= e($pr) ?>" <?= ($application['priority'] ?? 'Medium') === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($isEdit): ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Current Status *</label>
                        <select name="status_id" class="form-select" required>
                            <?php foreach ($statuses as $st): ?>
                                <option value="<?= (int) $st['status_id'] ?>" <?= (int) $application['status_id'] === (int) $st['status_id'] ? 'selected' : '' ?>>
                                    <?= e($st['status_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Audit Note (if status changed)</label>
                        <input type="text" name="status_change_note" class="form-control" placeholder="e.g., Passed coding test">
                    </div>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info py-2 small mb-0">
                            New applications are submitted atomically via <code>CALL sp_submit_application(...)</code> with initial status <strong>Applied</strong>, automatically recorded in <code>application_status_history</code> by <code>trg_applications_after_insert</code>.
                        </div>
                    </div>
                <?php endif; ?>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Resume Version</label>
                    <input type="text" name="resume_version" class="form-control" maxlength="60" placeholder="e.g., CV_v2.4_JP" value="<?= e($application['resume_version'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Expected Salary</label>
                    <input type="number" name="expected_salary" class="form-control" min="0" value="<?= e($application['expected_salary'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="3" class="form-control"><?= e($application['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Application' : 'Submit Application' ?></button>
                <a href="<?= e(url('applications')) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
