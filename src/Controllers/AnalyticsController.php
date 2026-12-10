<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\View;
use CareerLog\Repositories\AnalyticsRepository;

final class AnalyticsController
{
    public function handle(string $action, string $method): void
    {
        $repo = new AnalyticsRepository();

        View::render('analytics/index', [
            'pageTitle'         => 'Analytics & Advanced SQL Reports',
            'activePage'        => 'analytics',
            'funnel'            => $repo->conversionFunnel(),
            'monthlyTrends'     => $repo->monthlyTrends(),
            'topCompanies'      => $repo->topCompaniesByInterviewRate(1, 10),
            'daysToInterview'   => $repo->avgDaysToFirstInterview(),
            'topSkills'         => $repo->topSkills(12),
            'interviewSubtypes' => $repo->interviewSubtypeSummary(),
        ]);
    }
}
