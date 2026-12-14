<?php

declare(strict_types=1);

/**
 * Builds a markdown coverage summary from a PHPUnit clover report, and
 * (if a baseline report is given) the change in coverage since that
 * baseline. Output is meant to be appended to $GITHUB_STEP_SUMMARY.
 *
 * Usage: php coverage-report.php <clover.xml> [<baseline-clover.xml>]
 */
const METRICS = [
    'Lines'    => ['statements', 'coveredstatements'],
    'Methods'  => ['methods', 'coveredmethods'],
    'Elements' => ['elements', 'coveredelements'],
];

/**
 * @return array<string, array{total: int, covered: int}>|null
 */
function readMetrics(?string $file): ?array
{
    if ($file === null || !is_file($file)) {
        return null;
    }

    $xml = simplexml_load_file($file);
    $node = $xml === false ? null : $xml->project->metrics ?? null;
    if ($node === null) {
        return null;
    }

    $result = [];
    foreach (METRICS as $label => [$total, $covered]) {
        $result[$label] = [
            'total'   => (int) $node[$total],
            'covered' => (int) $node[$covered],
        ];
    }

    return $result;
}

function percent(array $metric): float
{
    return $metric['total'] > 0
        ? ($metric['covered'] / $metric['total']) * 100
        : 100.0;
}

$current = readMetrics($argv[1] ?? 'build/logs/clover.xml');
$baseline = readMetrics($argv[2] ?? null);

echo "### Code Coverage\n\n";

if ($current === null) {
    echo "No coverage report was produced.\n";
    exit(0);
}

if ($baseline === null) {
    echo "_No baseline from `master` is available yet, so no change is shown._\n\n";
    echo "| Metric | Covered | Total | Coverage |\n|---|---:|---:|---:|\n";
} else {
    echo "| Metric | Covered | Total | Coverage | Change vs `master` |\n|---|---:|---:|---:|---:|\n";
}

foreach ($current as $label => $metric) {
    $row = sprintf(
        '| %s | %d | %d | %.2f%% |',
        $label,
        $metric['covered'],
        $metric['total'],
        percent($metric),
    );

    if ($baseline !== null) {
        $delta = percent($metric) - percent($baseline[$label]);
        $icon = match (true) {
            $delta > 0.005  => '🟢',
            $delta < -0.005 => '🔴',
            default         => '⚪',
        };
        $row .= sprintf(' %s %+.2f pp |', $icon, $delta);
    }

    echo $row . "\n";
}
