<?php

declare(strict_types=1);

/**
 * CareerLog Automated Indexing Benchmark Runner (CLI)
 * Usage: php benchmarks/run_benchmarks.php --tiers=1000,10000,100000 --warmup=3 --runs=15
 *
 * Outputs:
 *   - benchmarks/results/benchmark_results.csv
 *   - benchmarks/results/explain_plans.txt
 *   - docs/performance-report.md
 */

if (PHP_SAPI !== 'cli') {
    exit("Run from CLI only.\n");
}

require_once dirname(__DIR__) . '/config/app.php';

$opts   = getopt('', ['tiers::', 'warmup::', 'runs::', 'seed::']);
$tiers  = array_map('intval', explode(',', (string) ($opts['tiers'] ?? '1000,10000,100000')));
$warmup = max(1, (int) ($opts['warmup'] ?? 3));
$runs   = max(3, (int) ($opts['runs'] ?? 15));
$seed   = (int) ($opts['seed'] ?? 20261205);

$pdo = Database::getConnection();
$mysqlVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
$bufferPoolBytes = (int) $pdo->query('SELECT @@innodb_buffer_pool_size')->fetchColumn();
$bufferPoolMb = round($bufferPoolBytes / 1048576, 1);

// Resolve status IDs dynamically instead of hardcoding auto-increment values
$statusMap = [];
foreach ($pdo->query('SELECT status_id, status_name FROM statuses')->fetchAll() as $st) {
    $statusMap[$st['status_name']] = (int) $st['status_id'];
}
$idApplied   = $statusMap['Applied'] ?? 1;
$idScreening = $statusMap['Screening'] ?? 2;
$idTech      = $statusMap['Technical Interview'] ?? 3;
$idHr        = $statusMap['HR Interview'] ?? 4;
$idFinal     = $statusMap['Final Interview'] ?? 5;
$idOffer     = $statusMap['Offer'] ?? 6;
$interviewIdsSql = implode(', ', [$idTech, $idHr, $idFinal]);

$queriesBaseline = [
    'Q1_DateRangeSort' => "SELECT application_id, job_id, status_id, applied_date, priority
                           FROM applications
                           WHERE applied_date BETWEEN '2025-06-01' AND '2025-08-31'
                           ORDER BY applied_date DESC
                           LIMIT 100",
    'Q2_CompositeFilter' => "SELECT a.application_id, a.applied_date, j.title, c.name AS company_name
                             FROM applications a
                             INNER JOIN jobs j      ON a.job_id = j.job_id
                             INNER JOIN companies c ON j.company_id = c.company_id
                             WHERE a.status_id = {$idTech}
                               AND a.applied_date >= '2025-04-01'
                             ORDER BY a.applied_date DESC
                             LIMIT 50",
    'Q3_MonthlyIndustryAgg' => "SELECT c.industry, DATE_FORMAT(a.applied_date, '%Y-%m') AS app_month,
                                       COUNT(*) AS total_apps,
                                       SUM(CASE WHEN s.status_name = 'Offer' THEN 1 ELSE 0 END) AS offers
                                FROM applications a
                                INNER JOIN jobs j      ON a.job_id = j.job_id
                                INNER JOIN companies c ON j.company_id = c.company_id
                                INNER JOIN statuses s  ON a.status_id = s.status_id
                                WHERE a.applied_date >= '2025-01-01'
                                GROUP BY c.industry, DATE_FORMAT(a.applied_date, '%Y-%m')
                                ORDER BY app_month DESC, total_apps DESC",
    'Q4_CTEFunnel' => "WITH stage_reach AS (
                           SELECT h.application_id,
                                  MAX(CASE WHEN h.new_status_id = {$idScreening} THEN 1 ELSE 0 END) AS reached_screening,
                                  MAX(CASE WHEN h.new_status_id IN ({$interviewIdsSql}) THEN 1 ELSE 0 END) AS reached_interview,
                                  MAX(CASE WHEN h.new_status_id = {$idOffer} THEN 1 ELSE 0 END) AS reached_offer
                           FROM application_status_history h
                           GROUP BY h.application_id
                       )
                       SELECT COUNT(*) AS total_apps, SUM(reached_screening), SUM(reached_interview), SUM(reached_offer)
                       FROM stage_reach",
    'Q5_KeywordSearch' => "SELECT job_id, title, location, work_mode
                           FROM jobs
                           WHERE title LIKE '%Optimization%' OR description LIKE '%Optimization%'
                           LIMIT 50",
];

$queriesTuned = $queriesBaseline;
$queriesTuned['Q5_KeywordSearch'] = "SELECT job_id, title, location, work_mode
                                     FROM jobs
                                     WHERE MATCH(title, description) AGAINST('Optimization' IN NATURAL LANGUAGE MODE)
                                     LIMIT 50";

function median(array $values): float
{
    sort($values);
    $n = count($values);
    $mid = intdiv($n, 2);
    return ($n % 2 === 1) ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2.0;
}

function dropTunedIndexes(PDO $pdo): void
{
    $indexes = [
        ['applications', 'idx_applications_applied_date'],
        ['applications', 'idx_applications_status_date_job'],
        ['interviews', 'idx_interviews_outcome_scheduled'],
        ['application_status_history', 'idx_history_app_status_changed'],
        ['application_status_history', 'idx_history_new_status_changed'],
        ['companies', 'idx_companies_industry'],
        ['jobs', 'idx_jobs_employment_mode'],
        ['jobs', 'ft_jobs_title_description'],
    ];
    foreach ($indexes as [$table, $index]) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $index]);
        if ((int) $stmt->fetchColumn() > 0) {
            $pdo->exec("DROP INDEX `{$index}` ON `{$table}`");
        }
    }
    $pdo->exec('ANALYZE TABLE companies, jobs, applications, application_status_history, interviews');
}

function applyTunedIndexes(PDO $pdo): void
{
    dropTunedIndexes($pdo);
    $ddls = [
        'CREATE INDEX idx_applications_applied_date ON applications (applied_date DESC)',
        'CREATE INDEX idx_applications_status_date_job ON applications (status_id, applied_date DESC, job_id)',
        'CREATE INDEX idx_interviews_outcome_scheduled ON interviews (outcome, scheduled_at)',
        'CREATE INDEX idx_history_app_status_changed ON application_status_history (application_id, new_status_id, changed_at)',
        'CREATE INDEX idx_history_new_status_changed ON application_status_history (new_status_id, changed_at)',
        'CREATE INDEX idx_companies_industry ON companies (industry)',
        'CREATE INDEX idx_jobs_employment_mode ON jobs (employment_type, work_mode, deadline_date)',
        'CREATE FULLTEXT INDEX ft_jobs_title_description ON jobs (title, description)',
    ];
    foreach ($ddls as $sql) {
        $pdo->exec($sql);
    }
    $pdo->exec('ANALYZE TABLE companies, jobs, applications, application_status_history, interviews');
}

function measureStorageMb(PDO $pdo): array
{
    $row = $pdo->query(
        'SELECT ROUND(SUM(DATA_LENGTH) / 1048576, 2) AS data_mb,
                ROUND(SUM(INDEX_LENGTH) / 1048576, 2) AS index_mb
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()'
    )->fetch();
    return [(float) $row['data_mb'], (float) $row['index_mb']];
}

function measureBatchInsertMs(PDO $pdo, int $appliedStatusId): float
{
    // Measure full ACID committed write latency (including commit redo-log flush),
    // then clean up the isolated 2029-01-01+ benchmark rows afterward.
    $maxJob = (int) $pdo->query('SELECT MAX(job_id) FROM jobs')->fetchColumn();
    $pdo->exec('SET @skip_status_audit_trigger = 1');
    $t0 = hrtime(true);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'INSERT INTO applications (job_id, status_id, applied_date, application_source, priority)
         VALUES (?, ?, ?, "LinkedIn", "Medium")'
    );
    for ($i = 1; $i <= 1000; $i++) {
        $jobId = (($i - 1) % max(1, $maxJob)) + 1;
        $dayOff = intdiv($i - 1, max(1, $maxJob));
        $date = date('Y-m-d', strtotime('2029-01-01') + $dayOff * 86400);
        $stmt->execute([$jobId, $appliedStatusId, $date]);
    }
    $pdo->commit();
    $elapsedMs = (hrtime(true) - $t0) / 1e6;

    // Clean up temporary benchmark writes so subsequent read queries see exact tier size
    $pdo->exec("DELETE FROM applications WHERE applied_date >= '2029-01-01'");
    $pdo->exec('SET @skip_status_audit_trigger = 0');
    return $elapsedMs;
}

$csvRows = [];
$explainLog = [];
$storageSummary = [];

foreach ($tiers as $tier) {
    echo "\n=== Tier: {$tier} application records ===\n";
    dropTunedIndexes($pdo);

    $seederCmd = sprintf(
        '%s %s --rows=%d --seed=%d',
        escapeshellarg(PHP_BINARY),
        escapeshellarg(BASE_PATH . '/database/seeds/seed_synthetic.php'),
        $tier,
        $seed
    );
    passthru($seederCmd, $exitCode);
    if ($exitCode !== 0) {
        fwrite(STDERR, "Seeder failed for tier {$tier}\n");
        exit(1);
    }

    foreach (['Baseline' => $queriesBaseline, 'Tuned' => $queriesTuned] as $cond => $qSet) {
        if ($cond === 'Baseline') {
            dropTunedIndexes($pdo);
        } else {
            applyTunedIndexes($pdo);
        }

        [$dataMb, $indexMb] = measureStorageMb($pdo);
        $insertMs = measureBatchInsertMs($pdo, $idApplied);
        $storageSummary[$tier][$cond] = [
            'data_mb'   => $dataMb,
            'index_mb'  => $indexMb,
            'insert_ms' => round($insertMs, 2),
        ];

        echo sprintf("  [%s] Data: %.2f MB | Index: %.2f MB | Q6 1k-INSERT: %.2f ms\n", $cond, $dataMb, $indexMb, $insertMs);

        foreach ($qSet as $qName => $sql) {
            // Warm-up runs
            for ($w = 0; $w < $warmup; $w++) {
                $pdo->query($sql)->fetchAll();
            }

            // Measured runs
            $times = [];
            for ($r = 0; $r < $runs; $r++) {
                $t0 = hrtime(true);
                $pdo->query($sql)->fetchAll();
                $times[] = (hrtime(true) - $t0) / 1e6;
            }

            $med = round(median($times), 3);
            $min = round(min($times), 3);
            $max = round(max($times), 3);

            $plan = (string) $pdo->query('EXPLAIN ANALYZE ' . $sql)->fetchColumn();
            $explainLog[] = "=== Tier {$tier} | {$cond} | {$qName} (median {$med} ms) ===\n{$plan}\n";

            $csvRows[] = [
                'tier'      => $tier,
                'condition' => $cond,
                'query'     => $qName,
                'median_ms' => $med,
                'min_ms'    => $min,
                'max_ms'    => $max,
            ];
            echo sprintf("    %-22s median=%7.3f ms (min=%.3f, max=%.3f)\n", $qName, $med, $min, $max);
        }
    }
}

// Export CSV
$csvPath = BASE_PATH . '/benchmarks/results/benchmark_results.csv';
$fp = fopen($csvPath, 'w');
fputcsv($fp, ['tier', 'condition', 'query', 'median_ms', 'min_ms', 'max_ms']);
foreach ($csvRows as $row) {
    fputcsv($fp, $row);
}
fclose($fp);

// Export EXPLAIN ANALYZE plans
$planPath = BASE_PATH . '/benchmarks/results/explain_plans.txt';
file_put_contents($planPath, implode("\n", $explainLog));

// Generate Markdown Performance Report
$pivot = [];
foreach ($csvRows as $r) {
    $pivot[$r['tier']][$r['query']][$r['condition']] = $r['median_ms'];
}

$md = [];
$md[] = '# CareerLog — Database Indexing Performance Evaluation Report';
$md[] = '';
$md[] = '- **Generated:** ' . date('Y-m-d H:i:s T');
$md[] = '- **MySQL Version:** `' . $mysqlVersion . '`';
$md[] = '- **InnoDB Buffer Pool:** `' . $bufferPoolMb . ' MB`';
$md[] = '- **Protocol:** `ANALYZE TABLE` before each condition, ' . $warmup . ' warm-up runs + ' . $runs . ' measured runs (median ms)';
$md[] = '';
$md[] = '## 1. Read Query Latency (Baseline vs. Tuned Indexes)';
$md[] = '';
$md[] = '| Dataset Tier | Query | Baseline Median (ms) | Tuned Median (ms) | Speedup |';
$md[] = '|---:|---|---:|---:|---:|';
foreach ($pivot as $tier => $queries) {
    foreach ($queries as $qName => $conds) {
        $base  = $conds['Baseline'] ?? 0.0;
        $tuned = $conds['Tuned'] ?? 0.0;
        $speedup = ($tuned > 0) ? sprintf('%.2fx', $base / $tuned) : '—';
        $md[] = sprintf('| %s | `%s` | %.3f | %.3f | **%s** |', number_format((int) $tier), $qName, $base, $tuned, $speedup);
    }
}
$md[] = '';
$md[] = '## 2. Storage Footprint & Write Overhead (Q6: 1,000-Row Batch INSERT)';
$md[] = '';
$md[] = '| Dataset Tier | Condition | Data Size (MB) | Index Size (MB) | Q6 Batch INSERT (ms) |';
$md[] = '|---:|---|---:|---:|---:|';
foreach ($storageSummary as $tier => $conds) {
    foreach ($conds as $cond => $m) {
        $md[] = sprintf('| %s | %s | %.2f | %.2f | %.2f |', number_format((int) $tier), $cond, $m['data_mb'], $m['index_mb'], $m['insert_ms']);
    }
}
$md[] = '';
$md[] = 'Full `EXPLAIN ANALYZE` execution plans are saved in [`benchmarks/results/explain_plans.txt`](../benchmarks/results/explain_plans.txt).';

file_put_contents(BASE_PATH . '/docs/performance-report.md', implode("\n", $md) . "\n");
echo "\nSaved results to benchmarks/results/benchmark_results.csv, explain_plans.txt, and docs/performance-report.md\n";
