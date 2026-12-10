<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0 fw-bold">Companies</h3>
        <small class="text-muted">Protected by <code>UNIQUE(name, headquarters_city)</code> and <code>ON DELETE RESTRICT</code></small>
    </div>
    <a href="<?= e(url('companies', ['action' => 'create'])) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Add Company
    </a>
</div>

<form method="GET" class="card card-body shadow-sm mb-3">
    <input type="hidden" name="page" value="companies">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small text-muted mb-1">Search Name or City</label>
            <input type="text" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="e.g., Kyoto, Sakura...">
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Industry</label>
            <select name="industry" class="form-select">
                <option value="">All Industries</option>
                <?php foreach ($industries as $ind): ?>
                    <option value="<?= e($ind) ?>" <?= $filters['industry'] === $ind ? 'selected' : '' ?>><?= e($ind) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            <a href="<?= e(url('companies')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Company</th>
                    <th>Industry</th>
                    <th>Location</th>
                    <th>Size</th>
                    <th class="text-center">Jobs</th>
                    <th class="text-center">Applications</th>
                    <th class="text-center">Offers</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($companies === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No companies found.</td></tr>
            <?php else: ?>
                <?php foreach ($companies as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($c['name']) ?></div>
                            <?php if (!empty($c['website_url'])): ?>
                                <a href="<?= e($c['website_url']) ?>" target="_blank" rel="noopener" class="small text-decoration-none">
                                    <?= e($c['website_url']) ?> <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= e($c['industry']) ?></span></td>
                        <td><?= e($c['headquarters_city']) ?>, <?= e($c['country']) ?></td>
                        <td class="small"><?= e($c['company_size']) ?></td>
                        <td class="text-center"><span class="badge bg-secondary"><?= (int) $c['total_jobs'] ?></span></td>
                        <td class="text-center"><span class="badge bg-primary"><?= (int) $c['total_applications'] ?></span></td>
                        <td class="text-center"><span class="badge bg-success"><?= (int) $c['offers_received'] ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(url('companies', ['action' => 'edit', 'id' => $c['company_id']])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="<?= e(url('companies', ['action' => 'delete'])) ?>" class="d-inline" data-confirm="Delete <?= e($c['name']) ?>? (Blocked by DB if jobs exist)">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="company_id" value="<?= (int) $c['company_id'] ?>">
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
