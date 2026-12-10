<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\Flash;
use CareerLog\Helpers\Input;
use CareerLog\Helpers\View;
use CareerLog\Repositories\CompanyRepository;
use CareerLog\Repositories\JobRepository;
use CareerLog\Repositories\SkillRepository;
use CareerLog\Services\ValidationService;

final class JobController
{
    private const WORK_MODES       = ['On-site', 'Hybrid', 'Remote'];
    private const EMPLOYMENT_TYPES = ['Full-time', 'Part-time', 'Contract', 'Internship'];
    private const SKILL_CATEGORIES = ['Language', 'Framework', 'Database', 'Cloud/DevOps', 'Soft Skill', 'Other'];

    private JobRepository $jobs;
    private CompanyRepository $companies;
    private SkillRepository $skills;

    public function __construct()
    {
        $this->jobs      = new JobRepository();
        $this->companies = new CompanyRepository();
        $this->skills    = new SkillRepository();
    }

    public function handle(string $action, string $method): void
    {
        if ($method === 'POST') {
            match ($action) {
                'store'       => $this->store(),
                'update'      => $this->update(),
                'delete'      => $this->delete(),
                'store_skill' => $this->storeSkill(),
                default       => redirect(url('jobs')),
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
        $filters = [
            'q'               => Input::string($_GET, 'q'),
            'search_mode'     => Input::enum($_GET, 'search_mode', ['like', 'fulltext'], 'like'),
            'company_id'      => Input::positiveInt($_GET, 'company_id'),
            'employment_type' => Input::string($_GET, 'employment_type'),
            'work_mode'       => Input::string($_GET, 'work_mode'),
        ];
        $pageNum = max(1, Input::positiveInt($_GET, 'p', 1));
        $hasFulltext = $this->jobs->hasFulltextIndex();
        if ($filters['search_mode'] === 'fulltext' && !$hasFulltext && $filters['q'] !== '') {
            Flash::set('info', 'FULLTEXT index (ft_jobs_title_description) is not active yet—apply 04_indexes.sql to enable MATCH...AGAINST. Falling back to LIKE search.');
        }

        View::render('jobs/index', [
            'pageTitle'       => 'Jobs & Skills',
            'activePage'      => 'jobs',
            'result'          => $this->jobs->search($filters, $pageNum, 15),
            'companies'       => $this->companies->listOptions(),
            'employmentTypes' => self::EMPLOYMENT_TYPES,
            'workModes'       => self::WORK_MODES,
            'skillCategories' => self::SKILL_CATEGORIES,
            'hasFulltext'     => $hasFulltext,
            'filters'         => $filters,
        ]);
    }

    private function form(?int $id): void
    {
        $job = $id ? $this->jobs->find($id) : null;
        if ($id && !$job) {
            Flash::set('warning', 'Job position not found.');
            redirect(url('jobs'));
        }

        $old = Flash::consumeOld();
        $formData = $job ? array_merge($job, $old) : ($old !== [] ? $old : null);
        $selectedSkills = isset($old['skill_ids']) && is_array($old['skill_ids'])
            ? array_map('intval', $old['skill_ids'])
            : ($job ? $this->skills->skillIdsForJob((int) $job['job_id']) : []);

        View::render('jobs/form', [
            'pageTitle'        => $job ? 'Edit Job Position' : 'Add Job Position',
            'activePage'       => 'jobs',
            'job'              => $formData,
            'companies'        => $this->companies->listOptions(),
            'skills'           => $this->skills->all(),
            'selectedSkillIds' => $selectedSkills,
            'workModes'        => self::WORK_MODES,
            'employmentTypes'  => self::EMPLOYMENT_TYPES,
        ]);
    }

    private function store(): void
    {
        $data = $this->extractInput();
        $skillIds = isset($_POST['skill_ids']) && is_array($_POST['skill_ids']) ? $_POST['skill_ids'] : [];
        $errors = ValidationService::validateJob($data);
        if ($errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors));
            redirect(url('jobs', ['action' => 'create']));
        }

        $this->jobs->createWithSkills($data, $skillIds);
        Flash::set('success', 'Job "' . $data['title'] . '" created with skill tags.');
        redirect(url('jobs'));
    }

    private function update(): void
    {
        $id = Input::positiveInt($_POST, 'job_id');
        $data = $this->extractInput();
        $skillIds = isset($_POST['skill_ids']) && is_array($_POST['skill_ids']) ? $_POST['skill_ids'] : [];
        $errors = ValidationService::validateJob($data);
        if ($id <= 0 || $errors !== []) {
            Flash::setOld($_POST);
            Flash::set('danger', implode(' ', $errors ?: ['Invalid job ID.']));
            redirect(url('jobs', ['action' => 'edit', 'id' => $id]));
        }

        $this->jobs->updateWithSkills($id, $data, $skillIds);
        Flash::set('success', 'Job "' . $data['title'] . '" updated.');
        redirect(url('jobs'));
    }

    private function delete(): void
    {
        $id = Input::positiveInt($_POST, 'job_id');
        if ($id > 0) {
            $this->jobs->delete($id);
            Flash::set('success', 'Job deleted.');
        }
        redirect(url('jobs'));
    }

    private function storeSkill(): void
    {
        $name     = Input::string($_POST, 'skill_name');
        $category = Input::enum($_POST, 'category', self::SKILL_CATEGORIES, 'Other');
        if ($name === '') {
            Flash::set('danger', 'Skill name is required.');
            redirect(url('jobs'));
        }

        $this->skills->create($name, $category);
        Flash::set('success', 'Skill "' . $name . '" added to the skills catalog.');
        redirect(url('jobs'));
    }

    private function extractInput(): array
    {
        return [
            'company_id'      => Input::positiveInt($_POST, 'company_id'),
            'title'           => Input::string($_POST, 'title'),
            'location'        => Input::string($_POST, 'location'),
            'work_mode'       => Input::enum($_POST, 'work_mode', self::WORK_MODES, 'Hybrid'),
            'employment_type' => Input::enum($_POST, 'employment_type', self::EMPLOYMENT_TYPES, 'Full-time'),
            'salary_min'      => Input::nullableInt($_POST, 'salary_min'),
            'salary_max'      => Input::nullableInt($_POST, 'salary_max'),
            'currency'        => strtoupper(substr(Input::string($_POST, 'currency', 'JPY'), 0, 3)),
            'posted_date'     => Input::nullableString($_POST, 'posted_date'),
            'deadline_date'   => Input::nullableString($_POST, 'deadline_date'),
            'posting_url'     => Input::nullableString($_POST, 'posting_url'),
            'description'     => Input::nullableString($_POST, 'description'),
        ];
    }
}
