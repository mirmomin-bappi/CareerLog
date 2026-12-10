<?php

declare(strict_types=1);

/**
 * CareerLog Deterministic Synthetic Data Generator (CLI)
 * Usage: php database/seeds/seed_synthetic.php --rows=10000 --seed=20261205
 *
 * Guarantees:
 * - 100% reproducible via fixed mt_srand($seed)
 * - Collision-free UNIQUE(job_id, applied_date) pairs even at 100,000+ rows
 * - Batched multi-row INSERTs inside transactions for high speed
 * - Populates realistic status history and EERM interview subtypes
 */

if (PHP_SAPI !== 'cli') {
    exit("This script must be run from the command line.\n");
}

require_once dirname(__DIR__, 2) . '/config/app.php';

$opts = getopt('', ['rows::', 'seed::']);
$targetApps = max(100, (int) ($opts['rows'] ?? 1000));
$seed       = (int) ($opts['seed'] ?? 20261205);

mt_srand($seed);
$pdo = Database::getConnection();
$startTime = microtime(true);

echo sprintf("Seeding %d synthetic applications (seed=%d)...\n", $targetApps, $seed);

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'interview_hr_details',
    'interview_technical_details',
    'interviews',
    'application_status_history',
    'applications',
    'job_skills',
    'jobs',
    'companies',
] as $tbl) {
    $pdo->exec("TRUNCATE TABLE {$tbl}");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

// Ensure lookup tables exist
$statuses = $pdo->query('SELECT status_id, status_name, stage_order FROM statuses ORDER BY stage_order ASC')->fetchAll();
$skills   = $pdo->query('SELECT skill_id FROM skills')->fetchAll(PDO::FETCH_COLUMN);
if ($statuses === [] || $skills === []) {
    fwrite(STDERR, "ERROR: statuses/skills lookup tables are empty. Run seed_reference_data.sql first.\n");
    exit(1);
}

$statusByName = [];
foreach ($statuses as $s) {
    $statusByName[$s['status_name']] = (int) $s['status_id'];
}

$industries  = ['Cloud & SaaS', 'FinTech', 'E-Commerce', 'Data & AI', 'Web Development', 'HealthTech', 'Mobility & IoT', 'Enterprise Software'];
$cities      = ['Tokyo', 'Kyoto', 'Osaka', 'Nagoya', 'Fukuoka', 'Yokohama', 'Sapporo', 'Kobe'];
$sizes       = ['Startup (1-50)', 'SME (51-250)', 'Mid-Market (251-1000)', 'Enterprise (1000+)'];
$workModes   = ['On-site', 'Hybrid', 'Remote'];
$empTypes    = ['Full-time', 'Part-time', 'Contract', 'Internship'];
$sources     = ['Company Portal', 'LinkedIn', 'Indeed', 'Referral', 'University Career Center', 'Recruiter', 'Other'];
$priorities  = ['Low', 'Medium', 'High'];
$rolePrefixes = ['Junior', 'Mid-Level', 'Senior', 'Graduate', 'Lead'];
$roleDomains  = [
    'PHP Backend Engineer',
    'MySQL Database Developer',
    'Full-Stack Web Developer',
    'Data & SQL Analyst',
    'Cloud Infrastructure Engineer',
    'Systems Performance Specialist',
    'API Platform Engineer',
    'Web Application Developer',
];
$descKeywords = [
    'MySQL indexing, B+Tree optimization, PHP PDO prepared statements, and REST API design.',
    'Relational database normalization, SQL analytics, CTEs, window functions, and Bootstrap dashboards.',
    'High-throughput InnoDB transaction tuning, Docker containers, Linux administration, and AWS.',
    'Full-stack web systems engineering with Core PHP, JavaScript, Chart.js reporting, and automated testing.',
];

// Scale companies & jobs proportionally so (job_id, applied_date) never collides
$numCompanies = max(50, (int) ceil($targetApps / 200));
$numJobs      = max(250, (int) ceil($targetApps / 20)); // up to 20 distinct dates per job easily fits in 730 days

// 1. Seed Companies
$pdo->beginTransaction();
$compStmt = $pdo->prepare(
    'INSERT INTO companies (name, industry, headquarters_city, country, company_size, website_url)
     VALUES (?, ?, ?, ?, ?, ?)'
);
for ($i = 1; $i <= $numCompanies; $i++) {
    $city = $cities[$i % count($cities)];
    $compStmt->execute([
        sprintf('SynthTech Corp %04d', $i),
        $industries[mt_rand(0, count($industries) - 1)],
        $city,
        'Japan',
        $sizes[mt_rand(0, count($sizes) - 1)],
        sprintf('https://synthtech%04d.example.jp', $i),
    ]);
}
$pdo->commit();

// 2. Seed Jobs + M:N job_skills
$pdo->beginTransaction();
$jobStmt = $pdo->prepare(
    'INSERT INTO jobs (company_id, title, location, work_mode, employment_type, salary_min, salary_max, currency, posted_date, deadline_date, description)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$baseEpoch = strtotime('2024-12-01');
for ($j = 1; $j <= $numJobs; $j++) {
    $companyId = (($j - 1) % $numCompanies) + 1;
    $salMin    = mt_rand(38, 70) * 100000;
    $salMax    = $salMin + mt_rand(8, 25) * 100000;
    $postedTs  = $baseEpoch + mt_rand(0, 680) * 86400;
    $deadTs    = $postedTs + mt_rand(20, 90) * 86400;
    $title     = $rolePrefixes[mt_rand(0, count($rolePrefixes) - 1)] . ' ' . $roleDomains[mt_rand(0, count($roleDomains) - 1)];

    $jobStmt->execute([
        $companyId,
        $title,
        $cities[mt_rand(0, count($cities) - 1)],
        $workModes[mt_rand(0, count($workModes) - 1)],
        $empTypes[mt_rand(0, count($empTypes) - 1)],
        $salMin,
        $salMax,
        'JPY',
        date('Y-m-d', $postedTs),
        date('Y-m-d', $deadTs),
        $descKeywords[mt_rand(0, count($descKeywords) - 1)],
    ]);
}
$pdo->commit();

// Tag 3 skills per job in batches
$pdo->beginTransaction();
$skillCount = count($skills);
$jsBatch = [];
for ($j = 1; $j <= $numJobs; $j++) {
    $offset = mt_rand(0, $skillCount - 1);
    for ($k = 0; $k < 3; $k++) {
        $skId = (int) $skills[($offset + $k) % $skillCount];
        $jsBatch[] = sprintf("(%d,%d,'%s')", $j, $skId, $k < 2 ? 'Required' : 'Preferred');
    }
    if (count($jsBatch) >= 3000) {
        $pdo->exec('INSERT IGNORE INTO job_skills (job_id, skill_id, requirement_level) VALUES ' . implode(',', $jsBatch));
        $jsBatch = [];
    }
}
if ($jsBatch !== []) {
    $pdo->exec('INSERT IGNORE INTO job_skills (job_id, skill_id, requirement_level) VALUES ' . implode(',', $jsBatch));
}
$pdo->commit();

// 3. Seed Applications, Status History & Interviews (batched, collision-free)
$pdo->exec('SET @skip_status_audit_trigger = 1');

$weightedStatuses = [
    'Applied', 'Applied', 'Applied',
    'Screening', 'Screening', 'Screening',
    'Technical Interview', 'Technical Interview',
    'HR Interview',
    'Final Interview',
    'Offer',
    'Rejected', 'Rejected', 'Rejected',
    'Withdrawn',
];

$appBatch  = [];
$histBatch = [];
$ivBatch   = [];
$techBatch = [];
$hrBatch   = [];

$nextInterviewId = 1;
$batchSize = 1000;
$startDateEpoch = strtotime('2025-01-01');

$pdo->beginTransaction();
for ($a = 1; $a <= $targetApps; $a++) {
    // Deterministic collision-free (job_id, applied_date):
    // Each job gets a unique day offset per application cycle
    $jobId     = (($a - 1) % $numJobs) + 1;
    $cycle     = intdiv($a - 1, $numJobs); // 0, 1, 2, ... up to ~19
    $dayOffset = ($cycle * 35) + mt_rand(0, 30); // disjoint 35-day windows -> zero collisions!
    $appEpoch  = $startDateEpoch + ($dayOffset * 86400);
    $appDate   = date('Y-m-d', $appEpoch);

    $stName   = $weightedStatuses[mt_rand(0, count($weightedStatuses) - 1)];
    $statusId = $statusByName[$stName];
    $src      = $sources[mt_rand(0, count($sources) - 1)];
    $prio     = $priorities[mt_rand(0, count($priorities) - 1)];
    $expSal   = mt_rand(45, 85) * 100000;

    $appBatch[] = sprintf(
        "(%d,%d,%d,'%s','%s','%s','CV_v2.%d',%d)",
        $a, $jobId, $statusId, $appDate, $src, $prio, mt_rand(0, 5), $expSal
    );

    // Status history rows
    $idApplied = $statusByName['Applied'];
    $idScreen  = $statusByName['Screening'];
    $idTech    = $statusByName['Technical Interview'];

    $histBatch[] = sprintf("(%d,NULL,%d,'%s 09:00:00','Initial application')", $a, $idApplied, $appDate);

    if (in_array($stName, ['Screening', 'Technical Interview', 'HR Interview', 'Final Interview', 'Offer', 'Rejected'], true)) {
        $dScreen = date('Y-m-d', $appEpoch + mt_rand(2, 7) * 86400);
        $histBatch[] = sprintf("(%d,%d,%d,'%s 11:00:00','Screening stage')", $a, $idApplied, $idScreen, $dScreen);
    }

    if (in_array($stName, ['Technical Interview', 'HR Interview', 'Final Interview', 'Offer'], true)) {
        $dTech = date('Y-m-d', $appEpoch + mt_rand(8, 16) * 86400);
        $histBatch[] = sprintf("(%d,%d,%d,'%s 14:00:00','Technical interview')", $a, $idScreen, $idTech, $dTech);

        // Create a TECHNICAL interview + subtype row
        $ivId = $nextInterviewId++;
        $ivOutcome = ($stName === 'Technical Interview') ? 'Scheduled' : 'Passed';
        $ivBatch[] = sprintf(
            "(%d,%d,'TECHNICAL',1,'%s 14:00:00',60,'Online','%s')",
            $ivId, $a, $dTech, $ivOutcome
        );
        $techScore = ($ivOutcome === 'Passed') ? sprintf('%.2f', mt_rand(7000, 9900) / 100) : 'NULL';
        $techBatch[] = sprintf(
            "(%d,'HackerRank','MySQL & PHP Architecture',%s,%d)",
            $ivId, $techScore, mt_rand(0, 1)
        );

        if (in_array($stName, ['HR Interview', 'Final Interview', 'Offer'], true)) {
            $dFinal = date('Y-m-d', $appEpoch + mt_rand(17, 28) * 86400);
            $histBatch[] = sprintf("(%d,%d,%d,'%s 16:00:00','Progressed to %s')", $a, $idTech, $statusId, $dFinal, $stName);

            $hrIvId = $nextInterviewId++;
            $hrOutcome = ($stName === 'HR Interview') ? 'Scheduled' : 'Passed';
            $ivBatch[] = sprintf(
                "(%d,%d,'HR',2,'%s 10:30:00',45,'Online','%s')",
                $hrIvId, $a, $dFinal, $hrOutcome
            );
            $rating = ($hrOutcome === 'Passed') ? (string) mt_rand(3, 5) : 'NULL';
            $hrBatch[] = sprintf(
                "(%d,'Technical Recruiter',%s,1,%d)",
                $hrIvId, $rating, mt_rand(0, 1)
            );
        }
    } elseif ($stName === 'Rejected' || $stName === 'Withdrawn') {
        $dEnd = date('Y-m-d', $appEpoch + mt_rand(9, 20) * 86400);
        $histBatch[] = sprintf("(%d,%d,%d,'%s 17:00:00','Closed')", $a, $idScreen, $statusId, $dEnd);
    }

    if (count($appBatch) >= $batchSize || $a === $targetApps) {
        $pdo->exec(
            'INSERT INTO applications (application_id, job_id, status_id, applied_date, application_source, priority, resume_version, expected_salary) VALUES '
            . implode(',', $appBatch)
        );
        if ($histBatch !== []) {
            $pdo->exec(
                'INSERT INTO application_status_history (application_id, old_status_id, new_status_id, changed_at, change_note) VALUES '
                . implode(',', $histBatch)
            );
        }
        if ($ivBatch !== []) {
            $pdo->exec(
                'INSERT INTO interviews (interview_id, application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome) VALUES '
                . implode(',', $ivBatch)
            );
        }
        if ($techBatch !== []) {
            $pdo->exec(
                'INSERT INTO interview_technical_details (interview_id, coding_platform, primary_topic, technical_score, system_design_included) VALUES '
                . implode(',', $techBatch)
            );
        }
        if ($hrBatch !== []) {
            $pdo->exec(
                'INSERT INTO interview_hr_details (interview_id, interviewer_role, culture_fit_rating, salary_discussed, relocation_discussed) VALUES '
                . implode(',', $hrBatch)
            );
        }

        $pdo->commit();
        $pdo->beginTransaction();

        $appBatch = $histBatch = $ivBatch = $techBatch = $hrBatch = [];
    }
}
$pdo->commit();
$pdo->exec('SET @skip_status_audit_trigger = 0');

$pdo->exec('ANALYZE TABLE companies, jobs, job_skills, applications, application_status_history, interviews, interview_technical_details, interview_hr_details');

$elapsed = microtime(true) - $startTime;
echo sprintf(
    "Done in %.2f s: %d companies, %d jobs, %d applications, %d interviews.\n",
    $elapsed,
    $numCompanies,
    $numJobs,
    $targetApps,
    $nextInterviewId - 1
);
