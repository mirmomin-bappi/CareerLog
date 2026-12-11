<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;

$isEdit = !empty($company['company_id']);
$actionUrl = url('companies', ['action' => $isEdit ? 'update' : 'store']);
?>
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold"><?= e($pageTitle) ?></h3>
            <a href="<?= e(url('companies')) ?>" class="btn btn-outline-secondary btn-sm">Back to Companies</a>
        </div>

        <form method="POST" action="<?= e($actionUrl) ?>" class="card card-body shadow-sm mb-4">
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="company_id" value="<?= (int) $company['company_id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Company Name *</label>
                    <input type="text" name="name" class="form-control" required maxlength="150" value="<?= e($company['name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Industry *</label>
                    <input type="text" name="industry" class="form-control" required maxlength="100" value="<?= e($company['industry'] ?? '') ?>" placeholder="e.g., Cloud & SaaS, FinTech">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Headquarters City *</label>
                    <input type="text" name="headquarters_city" class="form-control" required maxlength="100" value="<?= e($company['headquarters_city'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Country</label>
                    <input type="text" name="country" class="form-control" maxlength="100" value="<?= e($company['country'] ?? 'Japan') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Company Size</label>
                    <select name="company_size" class="form-select">
                        <?php foreach ($sizes as $s): ?>
                            <option value="<?= e($s) ?>" <?= ($company['company_size'] ?? 'SME (51-250)') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Website URL</label>
                    <input type="url" name="website_url" class="form-control" maxlength="255" placeholder="https://example.com" value="<?= e($company['website_url'] ?? '') ?>">
                    <div class="form-text">Validated by MySQL <code>CHECK (website_url REGEXP '^https?://')</code></div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="3" class="form-control"><?= e($company['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Company' : 'Save Company' ?></button>
                <a href="<?= e(url('companies')) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>

        <?php if ($isEdit): ?>
            <?php
                $cid = (int) $company['company_id'];
                $offerCount = count(array_filter($companyApps, static fn ($a): bool => ($a['status_name'] ?? '') === 'Offer'));
            ?>

            <!-- Linked Jobs Management -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold">
                        <i class="bi bi-card-checklist me-1 text-primary"></i>Jobs at <?= e($company['name']) ?>
                        <span class="badge bg-secondary ms-1"><?= count($companyJobs) ?></span>
                    </span>
                    <small class="text-muted">Controls the <strong>Jobs</strong> count (3NF)</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Job Title</th>
                                <th>Location / Mode</th>
                                <th>Type</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($companyJobs === []): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3 small">No jobs added for this company yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($companyJobs as $j): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($j['title']) ?></td>
                                    <td class="small"><?= e($j['location']) ?> · <span class="badge bg-light text-dark border"><?= e($j['work_mode']) ?></span></td>
                                    <td class="small"><?= e($j['employment_type']) ?></td>
                                    <td class="text-end">
                                        <a href="<?= e(url('jobs', ['action' => 'edit', 'id' => $j['job_id']])) ?>" class="btn btn-sm btn-outline-primary py-0">Edit</a>
                                        <form method="POST" action="<?= e(url('jobs', ['action' => 'delete'])) ?>" class="d-inline" data-confirm="Delete this job? (Blocked if applications exist)">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="job_id" value="<?= (int) $j['job_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <form method="POST" action="<?= e(url('companies', ['action' => 'quick_add_job'])) ?>" class="card-footer bg-light">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="company_id" value="<?= $cid ?>">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <input type="text" name="title" class="form-control form-control-sm" required placeholder="+ Quick add job title...">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="location" class="form-control form-control-sm" placeholder="City" value="<?= e($company['headquarters_city'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <select name="work_mode" class="form-select form-select-sm">
                                <?php foreach ($workModes as $wm): ?>
                                    <option value="<?= e($wm) ?>"><?= e($wm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="employment_type" class="form-select form-select-sm">
                                <?php foreach ($employmentTypes as $et): ?>
                                    <option value="<?= e($et) ?>"><?= e($et) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Add Job</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Linked Applications & Offers Management -->
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold">
                        <i class="bi bi-send-check me-1 text-success"></i>Applications &amp; Offers
                        <span class="badge bg-primary ms-1"><?= count($companyApps) ?> Apps</span>
                        <span class="badge bg-success ms-1"><?= $offerCount ?> Offers</span>
                    </span>
                    <small class="text-muted">Set status to <strong>Offer</strong> to update the <strong>Offers</strong> count</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Job Position</th>
                                <th>Applied Date</th>
                                <th>Status (Set Offer / Stage)</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($companyApps === []): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3 small">No applications submitted to this company yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($companyApps as $a): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($a['job_title']) ?></td>
                                    <td class="small"><?= e($a['applied_date']) ?></td>
                                    <td>
                                        <form method="POST" action="<?= e(url('companies', ['action' => 'quick_update_app_status'])) ?>" class="d-flex gap-1 align-items-center">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="company_id" value="<?= $cid ?>">
                                            <input type="hidden" name="application_id" value="<?= (int) $a['application_id'] ?>">
                                            <select name="status_id" class="form-select form-select-sm" style="max-width:170px;">
                                                <?php foreach ($statuses as $st): ?>
                                                    <option value="<?= (int) $st['status_id'] ?>" <?= (int) $a['status_id'] === (int) $st['status_id'] ? 'selected' : '' ?>>
                                                        <?= e($st['status_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-success py-0">Save</button>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= e(url('applications', ['action' => 'show', 'id' => $a['application_id']])) ?>" class="btn btn-sm btn-outline-info py-0">Timeline</a>
                                        <a href="<?= e(url('applications', ['action' => 'edit', 'id' => $a['application_id']])) ?>" class="btn btn-sm btn-outline-primary py-0">Edit</a>
                                        <form method="POST" action="<?= e(url('applications', ['action' => 'delete'])) ?>" class="d-inline" data-confirm="Delete this application?">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="application_id" value="<?= (int) $a['application_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($companyJobs !== []): ?>
                    <form method="POST" action="<?= e(url('companies', ['action' => 'quick_add_app'])) ?>" class="card-footer bg-light">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="company_id" value="<?= $cid ?>">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <select name="job_id" class="form-select form-select-sm" required>
                                    <option value="">+ Quick add application for job...</option>
                                    <?php foreach ($companyJobs as $j): ?>
                                        <option value="<?= (int) $j['job_id'] ?>"><?= e($j['title']) ?> (<?= e($j['location']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="applied_date" class="form-control form-control-sm" value="<?= e(date('Y-m-d')) ?>" required>
                            </div>
                            <div class="col-md-3 d-grid">
                                <button type="submit" class="btn btn-sm btn-outline-success">Add Application</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
