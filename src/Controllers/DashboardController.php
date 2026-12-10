<?php

declare(strict_types=1);

namespace CareerLog\Controllers;

use CareerLog\Helpers\View;
use CareerLog\Repositories\AnalyticsRepository;
use CareerLog\Repositories\ApplicationRepository;
use CareerLog\Repositories\InterviewRepository;

final class DashboardController
{
    public function handle(string $action, string $method): void
    {
        $analytics    = new AnalyticsRepository();
        $applications = new ApplicationRepository();
        $interviews   = new InterviewRepository();

        View::render('dashboard/index', [
            'pageTitle'          => 'Dashboard',
            'activePage'         => 'dashboard',
            'kpis'               => $analytics->dashboardKpis(),
            'statusBreakdown'    => $analytics->statusBreakdown(),
            'funnel'             => $analytics->conversionFunnel(),
            'upcomingInterviews' => $interviews->upcoming(6),
            'recentApplications' => $applications->search([], 1, 8)['rows'],
        ]);
    }
}
