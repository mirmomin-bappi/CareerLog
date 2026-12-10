<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Jobs &amp; Skills</h3>
        <small class="text-muted">Showing <?= count($result['rows']) ?> of <?= (int) $result['total'] ?> job positions (M:N <code>job_skills</code>)</small>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#addSkillCollapse">
            <i class="bi bi-tag me-1"></i>Add Skill
        </button>
        <a href="<?= e(url('jobs', ['action' => 'create'])) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add Job
        </a>
    </div>
</div>

<div class="collapse mb-3" id="addSkillCollapse">
    <form method="POST" action="<?= e(url('jobs', ['action' => 'store_skill'])) ?>" class="card card-body shadow-sm border-info">
        <?= Csrf::field() ?>
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">New Skill Name (<code>UNIQUE</code>)</label>
                <input type="text" name="skill_name" class="form-control form-control-sm" required maxlength="80" placeholder="e.g., Go, GraphQL, Kubernetes">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Category</label>
                <select name="category" class="form-select form-select-sm">
                    <?php foreach ($skillCategories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-info btn-sm text-dark fw-semibold w-100">Add to Skills Catalog</button>
            </div>
        </div>
    </form>
</div>

<form method="GET" class="card card-body shadow-sm mb-3">
    <input type="hidden" name="page" value="jobs">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Keyword</label>
            <input type="text" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Title, description, company">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Search Engine</label>
            <select name="search_mode" class="form-select">
                <option value="like" <?= ($filters['search_mode'] ?? 'like') === 'like' ? 'selected' : '' ?>>LIKE '%q%'</option>
                <option value="fulltext" <?= ($filters['search_mode'] ?? '') === 'fulltext' ? 'selected' : '' ?>>FULLTEXT <?= $hasFulltext ? '(Active)' : '(Index Off)' ?></option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Company</label>
            <select name="company_id" class="form-select">
                <option value="">All Companies</option>
                <?php foreach ($companies as $c): ?>
                    <option value="<?= (int) $c['company_id'] ?>" <?= (int) $filters['company_id'] === (int) $c['company_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Employment</label>
            <select name="employment_type" class="form-select">
                <option value="">All Types</option>
                <?php foreach ($employmentTypes as $et): ?>
                    <option value="<?= e($et) ?>" <?= $filters['employment_type'] === $et ? 'selected' : '' ?>><?= e($et) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small text-muted mb-1">Mode</label>
            <select name="work_mode" class="form-select">
                <option value="">All</option>
                <?php foreach ($workModes as $wm): ?>
                    <option value="<?= e($wm) ?>" <?= $filters['work_mode'] === $wm ? 'selected' : '' ?>><?= e($wm) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            <a href="<?= e(url('jobs')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Job Title &amp; Skills</th>
                    <th>Company</th>
                    <th>Location / Mode</th>
                    <th>Salary Range</th>
                    <th>Deadline</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result['rows'] === []): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No job positions found.</td></tr>
            <?php else: ?>
                <?php foreach ($result['rows'] as $j): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($j['title']) ?></div>
                            <?php if (!empty($j['skill_list'])): ?>
                                <div class="small text-muted mt-1">
                                    <?php foreach (explode(', ', (string) $j['skill_list']) as $sk): ?>
                                        <span class="badge bg-info-subtle text-dark border me-1"><?= e($sk) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($j['company_name']) ?></td>
                        <td class="small">
                            <?= e($j['location']) ?><br>
                            <span class="badge bg-light text-dark border"><?= e($j['work_mode']) ?></span>
                            <span class="badge bg-light text-dark border"><?= e($j['employment_type']) ?></span>
                        </td>
                        <td class="small">
                            <?php if ($j['salary_min'] !== null || $j['salary_max'] !== null): ?>
                                <?= e($j['currency']) ?> <?= number_format((int) $j['salary_min']) ?> – <?= number_format((int) $j['salary_max']) ?>
                            <?php else: ?>
                                <span class="text-muted">Unspecified</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e($j['deadline_date'] ?? '—') ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('jobs', ['action' => 'edit', 'id' => $j['job_id']])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="<?= e(url('jobs', ['action' => 'delete'])) ?>" class="d-inline" data-confirm="Delete this job? (Blocked by DB if applications exist)">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="job_id" value="<?= (int) $j['job_id'] ?>">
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
                    <a class="btn btn-outline-secondary" href="<?= e(url('jobs', array_merge($filters, ['p' => $result['page'] - 1]))) ?>">Previous</a>
                <?php endif; ?>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(url('jobs', array_merge($filters, ['p' => $result['page'] + 1]))) ?>">Next</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
