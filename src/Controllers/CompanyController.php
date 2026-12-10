<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\Flash;
use CareerLog\Helpers\Input;
use CareerLog\Helpers\View;
use CareerLog\Repositories\CompanyRepository;
use CareerLog\Services\ValidationService;

final class CompanyController
{
    private const SIZES = [
        'Startup (1-50)',
        'SME (51-250)',
        'Mid-Market (251-1000)',
        'Enterprise (1000+)',
    ];

    private CompanyRepository $repo;

    public function __construct()
    {
        $this->repo = new CompanyRepository();
    }

    public function handle(string $action, string $method): void
    {
        if ($method === 'POST') {
            match ($action) {
                'store'  => $this->store(),
                'update' => $this->update(),
                'delete' => $this->delete(),
                default  => redirect(url('companies')),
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

        View::render('companies/form', [
            'pageTitle'  => $company ? 'Edit Company' : 'Add Company',
            'activePage' => 'companies',
            'company'    => $formData,
            'sizes'      => self::SIZES,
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
