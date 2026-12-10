<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\Flash;
use CareerLog\Helpers\Input;
use CareerLog\Helpers\View;
use CareerLog\Repositories\ApplicationRepository;
use CareerLog\Repositories\InterviewRepository;
use CareerLog\Services\ValidationService;

final class InterviewController
{
    private const TYPES    = ['TECHNICAL', 'HR', 'FINAL'];
    private const MODES    = ['Online', 'In-Person', 'Phone'];
    private const OUTCOMES = ['Scheduled', 'Passed', 'Failed', 'Cancelled', 'No-Show'];

    private InterviewRepository $interviews;
    private ApplicationRepository $apps;

    public function __construct()
    {
        $this->interviews = new InterviewRepository();
        $this->apps       = new ApplicationRepository();
    }

    public function handle(string $action, string $method): void
    {
        if ($method === 'POST') {
            match ($action) {
                'store'  => $this->store(),
                'update' => $this->update(),
                'delete' => $this->delete(),
                default  => redirect(url('interviews')),
            };
        }

        match ($action) {
            'create' => $this->form(null),
            'edit'   => $this->form(Input::positiveInt($_GET, 'id')),
            default  => $this->index(),
        };
    }

    private function index(): void
    {
        $type    = Input::nullableString($_GET, 'type');
        $outcome = Input::nullableString($_GET, 'outcome');

        View::render('interviews/index', [
            'pageTitle'  => 'Interviews (EERM Subtypes)',
            'activePage' => 'interviews',
            'interviews' => $this->interviews->all($type, $outcome),
            'types'      => self::TYPES,
            'outcomes'   => self::OUTCOMES,
            'filters'    => ['type' => $type ?? '', 'outcome' => $outcome ?? ''],
        ]);
    }

    private function form(?int $id): void
    {
        $interview = $id ? $this->interviews->find($id) : null;
        if ($id && !$interview) {
            Flash::set('warning', 'Interview record not found.');
            redirect(url('interviews'));
        }

        $old = Flash::consumeOld();
        $formData = $interview ? array_merge($interview, $old) : ($old !== [] ? $old : null);

        View::render('interviews/form', [
            'pageTitle'            => $interview ? 'Edit Interview' : 'Schedule Interview',
            'activePage'           => 'interviews',
            'interview'            => $formData,
            'applications'         => $this->apps->listOptions(),
            'preselectedAppId'     => Input::positiveInt($_GET, 'application_id'),
            'types'                => self::TYPES,
            'modes'                => self::MODES,
            'outcomes'             => self::OUTCOMES,
        ]);
    }

    private function store(): void
    {
        $data = $this->extractInput();
        $errors = ValidationService::validateInterview($data);
        if ($errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors));
            redirect(url('interviews', ['action' => 'create', 'application_id' => $data['application_id']]));
        }

        $this->interviews->scheduleViaProcedure($data);
        Flash::set('success', 'Interview scheduled atomically with EERM subtype details.');
        redirect(url('interviews'));
    }

    private function update(): void
    {
        $id = Input::positiveInt($_POST, 'interview_id');
        $existing = $id > 0 ? $this->interviews->find($id) : null;
        if (!$existing) {
            Flash::set('warning', 'Interview not found.');
            redirect(url('interviews'));
        }

        $data = $this->extractInput();
        $data['application_id'] = (int) $existing['application_id'];
        $data['interview_type'] = (string) $existing['interview_type'];

        $errors = ValidationService::validateInterview($data);
        if ($errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors));
            redirect(url('interviews', ['action' => 'edit', 'id' => $id]));
        }

        $this->interviews->update($id, $data);
        Flash::set('success', 'Interview and subtype details updated.');
        redirect(url('interviews'));
    }

    private function delete(): void
    {
        $id = Input::positiveInt($_POST, 'interview_id');
        if ($id > 0) {
            $this->interviews->delete($id);
            Flash::set('success', 'Interview deleted.');
        }
        redirect(url('interviews'));
    }

    private function extractInput(): array
    {
        $scheduledRaw = Input::string($_POST, 'scheduled_at');
        $scheduledSql = str_replace('T', ' ', $scheduledRaw);
        if (strlen($scheduledSql) === 16) {
            $scheduledSql .= ':00';
        }

        return [
            'application_id'         => Input::positiveInt($_POST, 'application_id'),
            'interview_type'         => Input::enum($_POST, 'interview_type', self::TYPES, 'TECHNICAL'),
            'round_number'           => Input::positiveInt($_POST, 'round_number', 1),
            'scheduled_at'           => $scheduledSql,
            'duration_minutes'       => Input::positiveInt($_POST, 'duration_minutes', 60),
            'interview_mode'         => Input::enum($_POST, 'interview_mode', self::MODES, 'Online'),
            'outcome'                => Input::enum($_POST, 'outcome', self::OUTCOMES, 'Scheduled'),
            'feedback_notes'         => Input::nullableString($_POST, 'feedback_notes'),
            'coding_platform'        => Input::nullableString($_POST, 'coding_platform'),
            'primary_topic'          => Input::nullableString($_POST, 'primary_topic'),
            'technical_score'        => Input::nullableFloat($_POST, 'technical_score'),
            'system_design_included' => Input::bool($_POST, 'system_design_included'),
            'interviewer_role'       => Input::nullableString($_POST, 'interviewer_role'),
            'culture_fit_rating'     => Input::nullableInt($_POST, 'culture_fit_rating'),
            'salary_discussed'       => Input::bool($_POST, 'salary_discussed'),
            'relocation_discussed'   => Input::bool($_POST, 'relocation_discussed'),
        ];
    }
}
