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

        if ($app !== null) {
            $summary = $this->apps->findSummary((int) $app['application_id']);
            if ($summary !== null) {
                $app['company_name']     = $summary['company_name'];
                $app['company_industry'] = $summary['industry'];
                $app['job_title']        = $summary['job_title'];
                $app['job_location']     = $summary['job_location'];
                $app['work_mode']        = $summary['work_mode'];
                $app['employment_type']  = $summary['employment_type'];
            }
        }

        $old = Flash::consumeOld();
        $formData = $app ? array_merge($app, $old) : ($old !== [] ? $old : null);

        View::render('applications/form', [
            'pageTitle'       => $app ? 'Edit Application' : 'New Application',
            'activePage'      => 'applications',
            'application'     => $formData,
            'companies'       => $this->companies->listOptions(),
            'jobs'            => $this->jobs->listOptions(),
            'statuses'        => $this->apps->listStatuses(),
            'sources'         => self::SOURCES,
            'priorities'      => self::PRIORITIES,
            'workModes'       => self::WORK_MODES,
            'employmentTypes' => self::EMPLOYMENT_TYPES,
        ]);
    }

    private function store(): void
    {
        $data   = $this->extractInput();
        $errors = $this->validateCompanyAndJobInputs();
        $data['job_id'] = 1; // placeholder for application validation
        $errors = array_merge($errors, ValidationService::validateApplication($data));

        if ($errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors));
            redirect(url('applications', ['action' => 'create']));
        }

        $data['job_id'] = $this->findOrCreateJobFromInputs();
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

        $errors = $this->validateCompanyAndJobInputs();
        $data['job_id'] = 1;
        $errors = array_merge($errors, ValidationService::validateApplication($data));

        if ($id <= 0 || $data['status_id'] <= 0 || $errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors ?: ['Invalid application data.']));
            redirect(url('applications', ['action' => 'edit', 'id' => $id]));
        }

        $data['job_id'] = $this->findOrCreateJobFromInputs();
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

    /** @return string[] */
    private function validateCompanyAndJobInputs(): array
    {
        $errors = [];
        if (Input::string($_POST, 'company_name') === '') {
            $errors[] = 'Company name is required.';
        }
        if (Input::string($_POST, 'job_title') === '') {
            $errors[] = 'Job position / title is required.';
        }
        return $errors;
    }

    private function findOrCreateJobFromInputs(): int
    {
        $companyName = Input::string($_POST, 'company_name');
        $jobTitle    = Input::string($_POST, 'job_title');
        $location    = Input::string($_POST, 'job_location');
        $industry    = Input::string($_POST, 'company_industry');
        $workMode    = Input::enum($_POST, 'work_mode', self::WORK_MODES, 'Hybrid');
        $empType     = Input::enum($_POST, 'employment_type', self::EMPLOYMENT_TYPES, 'Full-time');

        $existingCompany = $this->companies->findByName($companyName);
        if ($existingCompany !== null) {
            $companyId = (int) $existingCompany['company_id'];
            $defaultCity = (string) $existingCompany['headquarters_city'];
        } else {
            $defaultCity = $location !== '' ? $location : 'Kyoto';
            $companyId = $this->companies->create([
                'name'              => $companyName,
                'industry'          => $industry !== '' ? $industry : 'Technology',
                'headquarters_city' => $defaultCity,
                'country'           => 'Japan',
                'company_size'      => 'SME (51-250)',
                'website_url'       => null,
                'notes'             => null,
            ]);
        }

        $existingJob = $this->jobs->findByCompanyAndTitle($companyId, $jobTitle);
        if ($existingJob !== null) {
            return (int) $existingJob['job_id'];
        }

        return $this->jobs->createWithSkills([
            'company_id'      => $companyId,
            'title'           => $jobTitle,
            'location'        => $location !== '' ? $location : $defaultCity,
            'work_mode'       => $workMode,
            'employment_type' => $empType,
            'salary_min'      => null,
            'salary_max'      => null,
            'currency'        => 'JPY',
            'posted_date'     => null,
            'deadline_date'   => null,
            'posting_url'     => null,
            'description'     => null,
        ], []);
    }
}
