<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\Flash;
use CareerLog\Helpers\Input;
use CareerLog\Helpers\View;
use CareerLog\Repositories\ApplicationRepository;
use CareerLog\Repositories\CompanyRepository;
use CareerLog\Repositories\JobRepository;
use CareerLog\Services\ValidationService;

final class CompanyController
{
    private const SIZES = [
        'Startup (1-50)',
        'SME (51-250)',
        'Mid-Market (251-1000)',
        'Enterprise (1000+)',
    ];
    private const WORK_MODES       = ['On-site', 'Hybrid', 'Remote'];
    private const EMPLOYMENT_TYPES = ['Full-time', 'Part-time', 'Contract', 'Internship'];

    private CompanyRepository $repo;
    private JobRepository $jobs;
    private ApplicationRepository $apps;

    public function __construct()
    {
        $this->repo = new CompanyRepository();
        $this->jobs = new JobRepository();
        $this->apps = new ApplicationRepository();
    }

    public function handle(string $action, string $method): void
    {
        if ($method === 'POST') {
            match ($action) {
                'store'                   => $this->store(),
                'update'                  => $this->update(),
                'delete'                  => $this->delete(),
                'quick_add_job'           => $this->quickAddJob(),
                'quick_add_app'           => $this->quickAddApp(),
                'quick_update_app_status' => $this->quickUpdateAppStatus(),
                default                   => redirect(url('companies')),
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
        $search   = Input::nullableString($_GET, 'q');
        $industry = Input::nullableString($_GET, 'industry');

        View::render('companies/index', [
            'pageTitle'  => 'Companies',
            'activePage' => 'companies',
            'companies'  => $this->repo->allWithPipeline($search, $industry),
            'industries' => $this->repo->listIndustries(),
            'filters'    => ['q' => $search ?? '', 'industry' => $industry ?? ''],
        ]);
    }

    private function form(?int $id): void
    {
        $company = $id ? $this->repo->find($id) : null;
        if ($id && !$company) {
            Flash::set('warning', 'Company not found.');
            redirect(url('companies'));
        }

        $old = Flash::consumeOld();
        $formData = $company ? array_merge($company, $old) : ($old !== [] ? $old : null);

        $companyJobs = $company ? $this->jobs->search(['company_id' => (int) $company['company_id']], 1, 50)['rows'] : [];
        $companyApps = $company ? $this->apps->search(['company_id' => (int) $company['company_id']], 1, 50)['rows'] : [];

        View::render('companies/form', [
            'pageTitle'       => $company ? 'Edit Company' : 'Add Company',
            'activePage'      => 'companies',
            'company'         => $formData,
            'sizes'           => self::SIZES,
            'workModes'       => self::WORK_MODES,
            'employmentTypes' => self::EMPLOYMENT_TYPES,
            'companyJobs'     => $companyJobs,
            'companyApps'     => $companyApps,
            'statuses'        => $company ? $this->apps->listStatuses() : [],
        ]);
    }

    private function store(): void
    {
        $data = $this->extractInput();
        $errors = ValidationService::validateCompany($data);
        if ($errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors));
            redirect(url('companies', ['action' => 'create']));
        }

        $this->repo->create($data);
        Flash::set('success', 'Company "' . $data['name'] . '" added successfully.');
        redirect(url('companies'));
    }

    private function update(): void
    {
        $id = Input::positiveInt($_POST, 'company_id');
        $data = $this->extractInput();
        $errors = ValidationService::validateCompany($data);
        if ($id <= 0 || $errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors ?: ['Invalid company ID.']));
            redirect(url('companies', ['action' => 'edit', 'id' => $id]));
        }

        $this->repo->update($id, $data);
        Flash::set('success', 'Company "' . $data['name'] . '" updated.');
        redirect(url('companies'));
    }

    private function delete(): void
    {
        $id = Input::positiveInt($_POST, 'company_id');
        if ($id > 0) {
            $this->repo->delete($id);
            Flash::set('success', 'Company deleted.');
        }
        redirect(url('companies'));
    }

    private function quickAddJob(): void
    {
        $companyId = Input::positiveInt($_POST, 'company_id');
        $title     = Input::string($_POST, 'title');
        $location  = Input::string($_POST, 'location');

        if ($companyId <= 0 || $title === '') {
            Flash::set('danger', 'Job title is required to add a job.');
            redirect(url('companies', ['action' => 'edit', 'id' => $companyId]));
        }

        $company = $this->repo->find($companyId);
        $this->jobs->createWithSkills([
            'company_id'      => $companyId,
            'title'           => $title,
            'location'        => $location !== '' ? $location : (string) ($company['headquarters_city'] ?? 'Kyoto'),
            'work_mode'       => Input::enum($_POST, 'work_mode', self::WORK_MODES, 'Hybrid'),
            'employment_type' => Input::enum($_POST, 'employment_type', self::EMPLOYMENT_TYPES, 'Full-time'),
            'salary_min'      => null,
            'salary_max'      => null,
            'currency'        => 'JPY',
            'posted_date'     => date('Y-m-d'),
            'deadline_date'   => null,
            'posting_url'     => null,
            'description'     => null,
        ], []);

        Flash::set('success', 'Job "' . $title . '" added under this company.');
        redirect(url('companies', ['action' => 'edit', 'id' => $companyId]));
    }

    private function quickAddApp(): void
    {
        $companyId = Input::positiveInt($_POST, 'company_id');
        $jobId     = Input::positiveInt($_POST, 'job_id');
        $date      = Input::string($_POST, 'applied_date', date('Y-m-d'));

        if ($companyId <= 0 || $jobId <= 0) {
            Flash::set('danger', 'Please select a job position to create an application.');
            redirect(url('companies', ['action' => 'edit', 'id' => $companyId]));
        }

        $this->apps->submitViaProcedure([
            'job_id'             => $jobId,
            'applied_date'       => $date,
            'application_source' => 'Company Portal',
            'priority'           => 'Medium',
            'resume_version'     => null,
            'expected_salary'    => null,
            'notes'              => null,
        ]);

        Flash::set('success', 'Application added under this company (audited by MySQL trigger).');
        redirect(url('companies', ['action' => 'edit', 'id' => $companyId]));
    }

    private function quickUpdateAppStatus(): void
    {
        $companyId = Input::positiveInt($_POST, 'company_id');
        $appId     = Input::positiveInt($_POST, 'application_id');
        $statusId  = Input::positiveInt($_POST, 'status_id');

        if ($appId > 0 && $statusId > 0) {
            $this->apps->updateStatus($appId, $statusId, 'Updated from Company Edit page');
            Flash::set('success', 'Application status updated (Offers count & audit history updated automatically).');
        }
        redirect(url('companies', ['action' => 'edit', 'id' => $companyId]));
    }

    private function extractInput(): array
    {
        return [
            'name'              => Input::string($_POST, 'name'),
            'industry'          => Input::string($_POST, 'industry'),
            'headquarters_city' => Input::string($_POST, 'headquarters_city'),
            'country'           => Input::string($_POST, 'country', 'Japan'),
            'company_size'      => Input::enum($_POST, 'company_size', self::SIZES, 'SME (51-250)'),
            'website_url'       => Input::nullableString($_POST, 'website_url'),
            'notes'             => Input::nullableString($_POST, 'notes'),
        ];
    }
}
