<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;

$isEdit = !empty($job['job_id']);
$actionUrl = url('jobs', ['action' => $isEdit ? 'update' : 'store']);
?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold"><?= e($pageTitle) ?></h3>
            <a href="<?= e(url('jobs')) ?>" class="btn btn-outline-secondary btn-sm">Back to Jobs</a>
        </div>

        <form method="POST" action="<?= e($actionUrl) ?>" class="card card-body shadow-sm">
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="job_id" value="<?= (int) $job['job_id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Company *</label>
                    <select name="company_id" class="form-select" required>
                        <option value="">Select company...</option>
                        <?php foreach ($companies as $c): ?>
                            <option value="<?= (int) $c['company_id'] ?>" <?= (int) ($job['company_id'] ?? 0) === (int) $c['company_id'] ? 'selected' : '' ?>>
                                <?= e($c['name']) ?> (<?= e($c['headquarters_city']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Job Title *</label>
                    <input type="text" name="title" class="form-control" required maxlength="150" value="<?= e($job['title'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Location *</label>
                    <input type="text" name="location" class="form-control" required maxlength="120" value="<?= e($job['location'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Work Mode</label>
                    <select name="work_mode" class="form-select">
                        <?php foreach ($workModes as $wm): ?>
                            <option value="<?= e($wm) ?>" <?= ($job['work_mode'] ?? 'Hybrid') === $wm ? 'selected' : '' ?>><?= e($wm) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Employment Type</label>
                    <select name="employment_type" class="form-select">
                        <?php foreach ($employmentTypes as $et): ?>
                            <option value="<?= e($et) ?>" <?= ($job['employment_type'] ?? 'Full-time') === $et ? 'selected' : '' ?>><?= e($et) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Salary Min</label>
                    <input type="number" name="salary_min" class="form-control" min="0" value="<?= e($job['salary_min'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Salary Max</label>
                    <input type="number" name="salary_max" class="form-control" min="0" value="<?= e($job['salary_max'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Currency</label>
                    <input type="text" name="currency" class="form-control" maxlength="3" value="<?= e($job['currency'] ?? 'JPY') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Posted Date</label>
                    <input type="date" name="posted_date" class="form-control" value="<?= e($job['posted_date'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Deadline Date</label>
                    <input type="date" name="deadline_date" class="form-control" value="<?= e($job['deadline_date'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Posting URL</label>
                    <input type="url" name="posting_url" class="form-control" placeholder="https://..." value="<?= e($job['posting_url'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Required Skills (M:N <code>job_skills</code>)</label>
                    <div class="border rounded p-3 bg-light row g-2">
                        <?php foreach ($skills as $sk): ?>
                            <div class="col-6 col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="skill_ids[]"
                                           id="skill_<?= (int) $sk['skill_id'] ?>"
                                           value="<?= (int) $sk['skill_id'] ?>"
                                           <?= in_array((int) $sk['skill_id'], $selectedSkillIds, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="skill_<?= (int) $sk['skill_id'] ?>">
                                        <?= e($sk['skill_name']) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Job Description</label>
                    <textarea name="description" rows="4" class="form-control"><?= e($job['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Job' : 'Save Job' ?></button>
                <a href="<?= e(url('jobs')) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
