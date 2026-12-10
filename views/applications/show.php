<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0 fw-bold"><?= e($application['job_title']) ?></h3>
        <div class="text-muted">
            <?= e($application['company_name']) ?> &middot; <?= e($application['job_location']) ?> &middot;
            <span class="badge bg-<?= e($application['badge_color']) ?>"><?= e($application['status_name']) ?></span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('interviews', ['action' => 'create', 'application_id' => $application['application_id']])) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-calendar-plus me-1"></i>Schedule Interview
        </a>
        <a href="<?= e(url('applications', ['action' => 'edit', 'id' => $application['application_id']])) ?>" class="btn btn-outline-primary btn-sm">Edit</a>
        <a href="<?= e(url('applications')) ?>" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Application Summary</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Applied Date</dt>
                    <dd class="col-7"><?= e($application['applied_date']) ?></dd>
                    <dt class="col-5 text-muted">Source</dt>
                    <dd class="col-7"><?= e($application['application_source']) ?></dd>
                    <dt class="col-5 text-muted">Priority</dt>
                    <dd class="col-7"><?= e($application['priority']) ?></dd>
                    <dt class="col-5 text-muted">Resume Version</dt>
                    <dd class="col-7"><?= e($application['resume_version'] ?? '—') ?></dd>
                    <dt class="col-5 text-muted">Expected Salary</dt>
                    <dd class="col-7"><?= $application['expected_salary'] !== null ? e($application['currency']) . ' ' . number_format((int) $application['expected_salary']) : '—' ?></dd>
                    <dt class="col-5 text-muted">Work Mode</dt>
                    <dd class="col-7"><?= e($application['work_mode']) ?> / <?= e($application['employment_type']) ?></dd>
                </dl>
                <?php if ($skills !== []): ?>
                    <hr>
                    <div class="small fw-semibold mb-1">Required Skills</div>
                    <?php foreach ($skills as $sk): ?>
                        <span class="badge bg-info-subtle text-dark border me-1 mb-1"><?= e($sk['skill_name']) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($rawApp['notes'])): ?>
                    <hr>
                    <div class="small fw-semibold mb-1">Notes</div>
                    <p class="small text-muted mb-0"><?= nl2br(e($rawApp['notes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Quick Status Transition (Trigger Audited)</div>
            <form method="POST" action="<?= e(url('applications', ['action' => 'update_status'])) ?>" class="card-body">
                <?= Csrf::field() ?>
                <input type="hidden" name="application_id" value="<?= (int) $application['application_id'] ?>">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">New Stage</label>
                    <select name="status_id" class="form-select form-select-sm">
                        <?php foreach ($statuses as $st): ?>
                            <option value="<?= (int) $st['status_id'] ?>" <?= (int) $application['status_id'] === (int) $st['status_id'] ? 'selected' : '' ?>>
                                <?= e($st['status_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Audit Note</label>
                    <input type="text" name="change_note" class="form-control form-control-sm" placeholder="Reason or milestone note">
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Update Status</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Immutable Status Audit Timeline</span>
                <span class="badge bg-light text-dark border"><code>application_status_history</code></span>
            </div>
            <div class="card-body">
                <?php if ($history === []): ?>
                    <p class="text-muted small mb-0">No status history recorded.</p>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($history as $h): ?>
                            <div class="timeline-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <?php if (!empty($h['old_status_name'])): ?>
                                            <span class="text-muted small"><?= e($h['old_status_name']) ?></span>
                                            <i class="bi bi-arrow-right mx-1 small"></i>
                                        <?php endif; ?>
                                        <span class="badge bg-<?= e($h['new_badge_color']) ?>"><?= e($h['new_status_name']) ?></span>
                                    </div>
                                    <small class="text-muted"><?= e($h['changed_at']) ?></small>
                                </div>
                                <?php if (!empty($h['change_note'])): ?>
                                    <div class="small text-muted mt-1"><?= e($h['change_note']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">Linked Interviews (EERM Subtypes)</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Round / Type</th>
                            <th>Scheduled</th>
                            <th>Subtype Details</th>
                            <th>Outcome</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($interviews === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3 small">No interviews scheduled yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($interviews as $iv): ?>
                            <tr>
                                <td class="small fw-semibold">R<?= (int) $iv['round_number'] ?> &middot; <?= e($iv['interview_type']) ?></td>
                                <td class="small"><?= e($iv['scheduled_at']) ?></td>
                                <td class="small">
                                    <?php if ($iv['interview_type'] === 'TECHNICAL'): ?>
                                        Topic: <?= e($iv['primary_topic'] ?? '—') ?>
                                        <?= $iv['technical_score'] !== null ? ' | Score: ' . e($iv['technical_score']) . '/100' : '' ?>
                                    <?php elseif ($iv['interview_type'] === 'HR'): ?>
                                        Role: <?= e($iv['interviewer_role'] ?? '—') ?>
                                        <?= $iv['culture_fit_rating'] !== null ? ' | Fit: ' . e($iv['culture_fit_rating']) . '/5' : '' ?>
                                    <?php else: ?>
                                        Final Executive / Panel Round
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?= e($iv['outcome']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
