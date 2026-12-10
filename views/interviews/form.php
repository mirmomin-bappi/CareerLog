<?php

declare(strict_types=1);

use CareerLog\Helpers\Csrf;

$isEdit = !empty($interview['interview_id']);
$actionUrl = url('interviews', ['action' => $isEdit ? 'update' : 'store']);
$selectedAppId = !empty($interview['application_id']) ? (int) $interview['application_id'] : (int) $preselectedAppId;
$selectedType  = !empty($interview['interview_type']) ? (string) $interview['interview_type'] : 'TECHNICAL';
$scheduledVal  = !empty($interview['scheduled_at']) ? str_replace(' ', 'T', substr((string) $interview['scheduled_at'], 0, 16)) : date('Y-m-d\TH:i', strtotime('+2 days'));
?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 fw-bold"><?= e($pageTitle) ?></h3>
            <a href="<?= e(url('interviews')) ?>" class="btn btn-outline-secondary btn-sm">Back to Interviews</a>
        </div>

        <form method="POST" action="<?= e($actionUrl) ?>" class="card card-body shadow-sm">
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="interview_id" value="<?= (int) $interview['interview_id'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Application *</label>
                    <select name="application_id" class="form-select" required <?= $isEdit ? 'disabled' : '' ?>>
                        <option value="">Select application...</option>
                        <?php foreach ($applications as $a): ?>
                            <option value="<?= (int) $a['application_id'] ?>" <?= $selectedAppId === (int) $a['application_id'] ? 'selected' : '' ?>>
                                #<?= (int) $a['application_id'] ?> — <?= e($a['company_name']) ?> / <?= e($a['job_title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Interview Type (EERM) *</label>
                    <select id="interview_type" name="interview_type" class="form-select" <?= $isEdit ? 'disabled' : '' ?>>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= e($t) ?>" <?= $selectedType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isEdit): ?>
                        <div class="form-text">Locked by disjoint subtype integrity rule.</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Round #</label>
                    <input type="number" name="round_number" class="form-control" min="1" value="<?= (int) ($interview['round_number'] ?? 1) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Scheduled At *</label>
                    <input type="datetime-local" name="scheduled_at" class="form-control" required value="<?= e($scheduledVal) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Minutes</label>
                    <input type="number" name="duration_minutes" class="form-control" min="10" max="480" value="<?= (int) ($interview['duration_minutes'] ?? 60) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Mode</label>
                    <select name="interview_mode" class="form-select">
                        <?php foreach ($modes as $m): ?>
                            <option value="<?= e($m) ?>" <?= ($interview['interview_mode'] ?? 'Online') === $m ? 'selected' : '' ?>><?= e($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($isEdit): ?>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Outcome</label>
                        <select name="outcome" class="form-select">
                            <?php foreach ($outcomes as $o): ?>
                                <option value="<?= e($o) ?>" <?= ($interview['outcome'] ?? 'Scheduled') === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <!-- EERM Subtype 1: Technical Interview Details -->
                <div id="technical-subtype-fields" class="col-12">
                    <div class="border rounded p-3 bg-light">
                        <h6 class="fw-bold text-primary mb-3">Technical Interview Subtype (<code>interview_technical_details</code>)</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Coding Platform</label>
                                <input type="text" name="coding_platform" class="form-control" placeholder="HackerRank, CoderPad..." value="<?= e($interview['coding_platform'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Primary Topic</label>
                                <input type="text" name="primary_topic" class="form-control" placeholder="SQL, Indexing, PHP PDO..." value="<?= e($interview['primary_topic'] ?? 'Algorithms & Databases') ?>">
                            </div>
                            <?php if ($isEdit): ?>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Technical Score (0–100)</label>
                                    <input type="number" step="0.5" min="0" max="100" name="technical_score" class="form-control" value="<?= e($interview['technical_score'] ?? '') ?>">
                                </div>
                            <?php endif; ?>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="system_design_included" id="sys_design" value="1" <?= !empty($interview['system_design_included']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="sys_design">Includes System / Database Design round</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- EERM Subtype 2: HR Interview Details -->
                <div id="hr-subtype-fields" class="col-12 d-none">
                    <div class="border rounded p-3 bg-light">
                        <h6 class="fw-bold text-info mb-3">HR Interview Subtype (<code>interview_hr_details</code>)</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Interviewer Role</label>
                                <input type="text" name="interviewer_role" class="form-control" placeholder="Technical Recruiter, HR Manager" value="<?= e($interview['interviewer_role'] ?? 'HR Recruiter') ?>">
                            </div>
                            <?php if ($isEdit): ?>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Culture-Fit Rating (1–5)</label>
                                    <input type="number" min="1" max="5" name="culture_fit_rating" class="form-control" value="<?= e($interview['culture_fit_rating'] ?? '') ?>">
                                </div>
                            <?php endif; ?>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="salary_discussed" id="sal_disc" value="1" <?= !empty($interview['salary_discussed']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="sal_disc">Salary / Compensation discussed</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="relocation_discussed" id="rel_disc" value="1" <?= !empty($interview['relocation_discussed']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="rel_disc">Relocation / Visa sponsorship discussed</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Feedback / Preparation Notes</label>
                    <textarea name="feedback_notes" rows="3" class="form-control"><?= e($interview['feedback_notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Interview' : 'Schedule Interview' ?></button>
                <a href="<?= e(url('interviews')) ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
