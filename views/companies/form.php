<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;

$isEdit = !empty($company['company_id']);
$actionUrl = url('companies', ['action' => $isEdit ? 'update' : 'store']);
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold"><?= e($pageTitle) ?></h3>
            <a href="<?= e(url('companies')) ?>" class="btn btn-outline-secondary btn-sm">Back to Companies</a>
        </div>

        <form method="POST" action="<?= e($actionUrl) ?>" class="card card-body shadow-sm">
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
    </div>
</div>
