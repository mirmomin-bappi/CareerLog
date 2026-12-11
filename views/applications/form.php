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
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="company_name">Company Name *</label>
                    <input type="text" id="company_name" name="company_name" list="existing_companies"
                           class="form-control" required maxlength="150"
                           placeholder="Type existing or new company name..."
                           value="<?= e($application['company_name'] ?? '') ?>">
                    <datalist id="existing_companies">
                        <?php foreach ($companies as $c): ?>
                            <option value="<?= e($c['name']) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="job_title">Job Position *</label>
                    <input type="text" id="job_title" name="job_title" list="existing_job_titles"
                           class="form-control" required maxlength="150"
                           placeholder="Type existing or new job title..."
                           value="<?= e($application['job_title'] ?? '') ?>">
                    <datalist id="existing_job_titles">
                        <?php
                        $seenTitles = [];
                        foreach ($jobs as $j):
                            if (isset($seenTitles[$j['title']])) continue;
                            $seenTitles[$j['title']] = true;
                        ?>
                            <option value="<?= e($j['title']) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Location</label>
                    <input type="text" name="job_location" class="form-control" maxlength="120"
                           placeholder="e.g., Kyoto, Tokyo"
                           value="<?= e($application['job_location'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Industry</label>
                    <input type="text" name="company_industry" class="form-control" maxlength="100"
                           placeholder="e.g., Software, FinTech"
                           value="<?= e($application['company_industry'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Work Mode</label>
                    <select name="work_mode" class="form-select">
                        <?php foreach ($workModes as $wm): ?>
                            <option value="<?= e($wm) ?>" <?= ($application['work_mode'] ?? 'Hybrid') === $wm ? 'selected' : '' ?>><?= e($wm) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Employment Type</label>
                    <select name="employment_type" class="form-select">
                        <?php foreach ($employmentTypes as $et): ?>
                            <option value="<?= e($et) ?>" <?= ($application['employment_type'] ?? 'Full-time') === $et ? 'selected' : '' ?>><?= e($et) ?></option>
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
