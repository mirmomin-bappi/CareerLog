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
                    <label class="form-label fw-semibold" for="job_id">Job Position *</label>
                    <?php $selectedJob = (string) ($application['job_id'] ?? ''); ?>
                    <select id="job_id" name="job_id" class="form-select" required>
                        <option value="">Select job position...</option>
                        <?php foreach ($jobs as $j): ?>
                            <option value="<?= (int) $j['job_id'] ?>" <?= $selectedJob === (string) $j['job_id'] ? 'selected' : '' ?>>
                                <?= e($j['company_name']) ?> — <?= e($j['title']) ?> (<?= e($j['location']) ?>)
                            </option>
                        <?php endforeach; ?>
                        <option value="__new__" <?= $selectedJob === '__new__' ? 'selected' : '' ?>>
                            + Add New Company &amp; Job Position...
                        </option>
                    </select>
                </div>

                <!-- Inline New Company & Job Panel (shown when "+ Add New Company & Job Position..." is selected) -->
                <div id="new-company-job-fields" class="col-12 <?= $selectedJob === '__new__' ? '' : 'd-none' ?>">
                    <div class="border rounded p-3 bg-light">
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="bi bi-building-add me-1"></i>New Company &amp; Job Position Details
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Company Name *</label>
                                <input type="text" name="new_company_name" data-new-required class="form-control form-control-sm" maxlength="150" placeholder="e.g., Kyoto Robotics Inc." value="<?= e($application['new_company_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Industry *</label>
                                <input type="text" name="new_company_industry" data-new-required class="form-control form-control-sm" maxlength="100" placeholder="e.g., Cloud &amp; SaaS, FinTech" value="<?= e($application['new_company_industry'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Headquarters City *</label>
                                <input type="text" name="new_company_city" data-new-required class="form-control form-control-sm" maxlength="100" placeholder="e.g., Kyoto" value="<?= e($application['new_company_city'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Country</label>
                                <input type="text" name="new_company_country" class="form-control form-control-sm" maxlength="100" value="<?= e($application['new_company_country'] ?? 'Japan') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Company Size</label>
                                <select name="new_company_size" class="form-select form-select-sm">
                                    <?php foreach ($companySizes as $cs): ?>
                                        <option value="<?= e($cs) ?>" <?= ($application['new_company_size'] ?? 'SME (51-250)') === $cs ? 'selected' : '' ?>><?= e($cs) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Company Website URL</label>
                                <input type="url" name="new_company_website" class="form-control form-control-sm" maxlength="255" placeholder="https://example.com" value="<?= e($application['new_company_website'] ?? '') ?>">
                            </div>

                            <div class="col-12"><hr class="my-1"></div>

                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Job Title *</label>
                                <input type="text" name="new_job_title" data-new-required class="form-control form-control-sm" maxlength="150" placeholder="e.g., Backend PHP Engineer" value="<?= e($application['new_job_title'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Job Location</label>
                                <input type="text" name="new_job_location" class="form-control form-control-sm" maxlength="120" placeholder="Defaults to city" value="<?= e($application['new_job_location'] ?? '') ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Work Mode</label>
                                <select name="new_job_work_mode" class="form-select form-select-sm">
                                    <?php foreach ($workModes as $wm): ?>
                                        <option value="<?= e($wm) ?>" <?= ($application['new_job_work_mode'] ?? 'Hybrid') === $wm ? 'selected' : '' ?>><?= e($wm) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Type</label>
                                <select name="new_job_employment_type" class="form-select form-select-sm">
                                    <?php foreach ($employmentTypes as $et): ?>
                                        <option value="<?= e($et) ?>" <?= ($application['new_job_employment_type'] ?? 'Full-time') === $et ? 'selected' : '' ?>><?= e($et) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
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
