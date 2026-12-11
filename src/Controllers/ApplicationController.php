<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\Flash;
use CareerLog\Helpers\Input;
use CareerLog\Helpers\View;
use CareerLog\Repositories\ApplicationRepository;
use CareerLog\Repositories\CompanyRepository;
use CareerLog\Repositories\InterviewRepository;
use CareerLog\Repositories\JobRepository;
use CareerLog\Repositories\SkillRepository;
use CareerLog\Services\ValidationService;

final class ApplicationController
{
    private const SOURCES          = ['Company Portal', 'LinkedIn', 'Indeed', 'Referral', 'University Career Center', 'Recruiter', 'Other'];
    private const PRIORITIES       = ['Low', 'Medium', 'High'];
    private const COMPANY_SIZES    = ['Startup (1-50)', 'SME (51-250)', 'Mid-Market (251-1000)', 'Enterprise (1000+)'];
    private const WORK_MODES       = ['On-site', 'Hybrid', 'Remote'];
    private const EMPLOYMENT_TYPES = ['Full-time', 'Part-time', 'Contract', 'Internship'];

    private ApplicationRepository $apps;
    private JobRepository $jobs;
    private CompanyRepository $companies;

    public function __construct()
    {
        $this->apps      = new ApplicationRepository();
        $this->jobs      = new JobRepository();
        $this->companies = new CompanyRepository();
    }

    public function handle(string $action, string $method): void
    {
        if ($method === 'POST') {
            match ($action) {
                'store'         => $this->store(),
                'update'        => $this->update(),
                'update_status' => $this->updateStatus(),
                'delete'        => $this->delete(),
                default         => redirect(url('applications')),
            };
        }

        match ($action) {
            'create' => $this->form(null),
            'edit'   => $this->form(Input::positiveInt($_GET, 'id')),
            'show'   => $this->show(Input::positiveInt($_GET, 'id')),
            default  => $this->index(),
        };
    }

    private function index(): void
    {
        $filters = [
            'q'               => Input::string($_GET, 'q'),
            'company_id'      => Input::positiveInt($_GET, 'company_id'),
            'status_id'       => Input::positiveInt($_GET, 'status_id'),
            'employment_type' => Input::string($_GET, 'employment_type'),
            'date_from'       => Input::string($_GET, 'date_from'),
            'date_to'         => Input::string($_GET, 'date_to'),
        ];
        $pageNum = max(1, Input::positiveInt($_GET, 'p', 1));

        View::render('applications/index', [
            'pageTitle'  => 'Applications',
            'activePage' => 'applications',
            'result'     => $this->apps->search($filters, $pageNum, 15),
            'companies'  => $this->companies->listOptions(),
            'statuses'   => $this->apps->listStatuses(),
            'filters'    => $filters,
        ]);
    }

    private function show(int $id): void
    {
        $app = $id > 0 ? $this->apps->findSummary($id) : null;
        if (!$app) {
            Flash::set('warning', 'Application not found.');
            redirect(url('applications'));
        }

        $interviews = (new InterviewRepository())->forApplication($id);
        $skills     = (new SkillRepository())->forJob((int) $app['job_id']);

        View::render('applications/show', [
            'pageTitle'   => 'Application #' . $id,
            'activePage'  => 'applications',
            'application' => $app,
            'rawApp'      => $this->apps->findRaw($id),
            'history'     => $this->apps->statusHistory($id),
            'interviews'  => $interviews,
            'skills'      => $skills,
            'statuses'    => $this->apps->listStatuses(),
        ]);
    }

    private function form(?int $id): void
    {
        $app = $id ? $this->apps->findRaw($id) : null;
        if ($id && !$app) {
            Flash::set('warning', 'Application not found.');
            redirect(url('applications'));
        }

        $old = Flash::consumeOld();
        $formData = $app ? array_merge($app, $old) : ($old !== [] ? $old : null);

        View::render('applications/form', [
            'pageTitle'       => $app ? 'Edit Application' : 'New Application',
            'activePage'      => 'applications',
            'application'     => $formData,
            'jobs'            => $this->jobs->listOptions(),
            'statuses'        => $this->apps->listStatuses(),
            'sources'         => self::SOURCES,
            'priorities'      => self::PRIORITIES,
            'companySizes'    => self::COMPANY_SIZES,
            'workModes'       => self::WORK_MODES,
            'employmentTypes' => self::EMPLOYMENT_TYPES,
        ]);
    }

    private function store(): void
    {
        $data = $this->extractInput();
        $errors = [];

        if (($_POST['job_id'] ?? '') === '__new__') {
            $data['job_id'] = $this->validateNewCompanyAndJob($errors);
        }

        $errors = array_merge($errors, ValidationService::validateApplication($data));
        if ($errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors));
            redirect(url('applications', ['action' => 'create']));
        }

        if (($_POST['job_id'] ?? '') === '__new__') {
            $data['job_id'] = $this->createCompanyAndJob();
        }

        $newId = $this->apps->submitViaProcedure($data);
        Flash::set('success', 'Application submitted (initial status logged automatically by MySQL trigger).');
        redirect(url('applications', ['action' => 'show', 'id' => $newId]));
    }

    private function update(): void
    {
        $id = Input::positiveInt($_POST, 'application_id');
        $data = $this->extractInput();
        $data['status_id'] = Input::positiveInt($_POST, 'status_id');
        $note = Input::nullableString($_POST, 'status_change_note');
        $errors = [];

        if (($_POST['job_id'] ?? '') === '__new__') {
            $data['job_id'] = $this->validateNewCompanyAndJob($errors);
        }

        $errors = array_merge($errors, ValidationService::validateApplication($data));
        if ($id <= 0 || $data['status_id'] <= 0 || $errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors ?: ['Invalid application data.']));
            redirect(url('applications', ['action' => 'edit', 'id' => $id]));
        }

        if (($_POST['job_id'] ?? '') === '__new__') {
            $data['job_id'] = $this->createCompanyAndJob();
        }

        $this->apps->update($id, $data, $note);
        Flash::set('success', 'Application updated.');
        redirect(url('applications', ['action' => 'show', 'id' => $id]));
    }

    private function updateStatus(): void
    {
        $id       = Input::positiveInt($_POST, 'application_id');
        $statusId = Input::positiveInt($_POST, 'status_id');
        $note     = Input::nullableString($_POST, 'change_note');

        if ($id > 0 && $statusId > 0) {
            $this->apps->updateStatus($id, $statusId, $note);
            Flash::set('success', 'Status updated and audited automatically in status history.');
        }
        redirect(url('applications', ['action' => 'show', 'id' => $id]));
    }

    private function delete(): void
    {
        $id = Input::positiveInt($_POST, 'application_id');
        if ($id > 0) {
            $this->apps->delete($id);
            Flash::set('success', 'Application and dependent history/interviews deleted (ON DELETE CASCADE).');
        }
        redirect(url('applications'));
    }

    private function extractInput(): array
    {
        return [
            'job_id'             => Input::positiveInt($_POST, 'job_id'),
            'applied_date'       => Input::string($_POST, 'applied_date', date('Y-m-d')),
            'application_source' => Input::enum($_POST, 'application_source', self::SOURCES, 'Company Portal'),
            'priority'           => Input::enum($_POST, 'priority', self::PRIORITIES, 'Medium'),
            'resume_version'     => Input::nullableString($_POST, 'resume_version'),
            'expected_salary'    => Input::nullableInt($_POST, 'expected_salary'),
            'notes'              => Input::nullableString($_POST, 'notes'),
        ];
    }

    private function extractNewCompanyInput(): array
    {
        return [
            'name'              => Input::string($_POST, 'new_company_name'),
            'industry'          => Input::string($_POST, 'new_company_industry'),
            'headquarters_city' => Input::string($_POST, 'new_company_city'),
            'country'           => Input::string($_POST, 'new_company_country', 'Japan'),
            'company_size'      => Input::enum($_POST, 'new_company_size', self::COMPANY_SIZES, 'SME (51-250)'),
            'website_url'       => Input::nullableString($_POST, 'new_company_website'),
            'notes'             => null,
        ];
    }

    private function extractNewJobInput(int $companyId): array
    {
        $city = Input::string($_POST, 'new_company_city');
        $location = Input::string($_POST, 'new_job_location');

        return [
            'company_id'      => $companyId,
            'title'           => Input::string($_POST, 'new_job_title'),
            'location'        => $location !== '' ? $location : $city,
            'work_mode'       => Input::enum($_POST, 'new_job_work_mode', self::WORK_MODES, 'Hybrid'),
            'employment_type' => Input::enum($_POST, 'new_job_employment_type', self::EMPLOYMENT_TYPES, 'Full-time'),
            'salary_min'      => null,
            'salary_max'      => null,
            'currency'        => 'JPY',
            'posted_date'     => null,
            'deadline_date'   => null,
            'posting_url'     => null,
            'description'     => null,
        ];
    }

    /** @param string[] $errors */
    private function validateNewCompanyAndJob(array &$errors): int
    {
        $companyData = $this->extractNewCompanyInput();
        $jobData     = $this->extractNewJobInput(1);
        $errors      = array_merge(
            $errors,
            ValidationService::validateCompany($companyData),
            ValidationService::validateJob($jobData)
        );
        // Return placeholder positive ID so validateApplication() does not add a redundant job_id error
        return 1;
    }

    private function createCompanyAndJob(): int
    {
        $companyData = $this->extractNewCompanyInput();
        $existing = $this->companies->findByNameAndCity($companyData['name'], $companyData['headquarters_city']);
        $companyId = $existing ? (int) $existing['company_id'] : $this->companies->create($companyData);

        $jobData = $this->extractNewJobInput($companyId);
        return $this->jobs->createWithSkills($jobData, []);
    }
}
