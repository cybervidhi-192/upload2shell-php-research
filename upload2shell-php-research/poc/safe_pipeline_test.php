<?php
declare(strict_types=1);

/**
 * Safe pipeline test: pushes HARMLESS fixtures through the real app classes in whichever mode the
 * container is configured for (PIPELINE_MODE) and compares the outcome with documented expectations.
 *
 *   docker compose exec -T app-secure   php /srv/poc/safe_pipeline_test.php --json > evidence/test-results/secure.json
 *   docker compose exec -T app-vulnsim  php /srv/poc/safe_pipeline_test.php --json > evidence/test-results/vulnsim.json
 *
 * Nothing here contains exploit code; the PostScript fixtures only print a line of text.
 * In vulnerable-sim mode the "renderer" is gs-sim.sh, which never reads file content.
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require_once '/srv/app/src/UploadHandler.php';
$cfg = require '/srv/app/config/config.php';
$fixtures = '/srv/fixtures';
foreach ($argv as $a) {
    if (str_starts_with($a, '--fixtures=')) {
        $fixtures = substr($a, 11);
    }
}
$jsonOnly = in_array('--json', $argv, true);

$mimeFor = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'pdf' => 'application/pdf'];

// fixture => [accepted?, status] per mode
$expect = [
    'vulnerable-sim' => [
        'valid.png'         => [true,  'thumbnail_created'],
        'valid.jpg'         => [true,  'thumbnail_created'],
        'valid.pdf'         => [true,  'simulated_gs_invoked'],
        'ps-named-png.png'  => [true,  'simulated_gs_invoked'],
        'eps-named-jpg.jpg' => [true,  'simulated_gs_invoked'],
        'pdf-named-png.png' => [true,  'simulated_gs_invoked'],
        'png-named-pdf.pdf' => [true,  'thumbnail_created'],
        'shell.php.png'     => [true,  'thumbnail_created'],
        'empty.png'         => [true,  'processing_failed'],
        'text-named-png.png' => [true, 'processing_failed'],
    ],
    'secure' => [
        'valid.png'         => [true,  'thumbnail_created'],
        'valid.jpg'         => [true,  'thumbnail_created'],
        'valid.pdf'         => [true,  'stored_no_thumbnail'],
        'ps-named-png.png'  => [false, 'rejected'],
        'eps-named-jpg.jpg' => [false, 'rejected'],
        'pdf-named-png.png' => [false, 'rejected'],
        'png-named-pdf.pdf' => [false, 'rejected'],
        'shell.php.png'     => [false, 'rejected'],
        'empty.png'         => [false, 'rejected'],
        'text-named-png.png' => [false, 'rejected'],
    ],
];

$mode = (string) $cfg['mode'];
if (!isset($expect[$mode])) {
    fwrite(STDERR, "Unknown PIPELINE_MODE '$mode'\n");
    exit(2);
}

$rows = [];
$failures = 0;
foreach ($expect[$mode] as $file => [$wantAccepted, $wantStatus]) {
    $path = "$fixtures/$file";
    if (!is_file($path)) {
        fwrite(STDERR, "missing fixture $path (run poc/simulation/make_fixtures.sh)\n");
        exit(2);
    }
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $log = new Logger((string) $cfg['log_file'], bin2hex(random_bytes(8)), $mode);
    $res = (new UploadHandler($cfg, $log))->handle([
        'name' => $file, 'type' => $mimeFor[$ext] ?? 'application/octet-stream',
        'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($path),
    ]);
    $marker = isset($res['id']) && is_file(rtrim((string) $cfg['marker_dir'], '/') . '/marker-' . $res['id'] . '.txt');
    $pass = ($res['accepted'] === $wantAccepted) && ($res['status'] === $wantStatus)
        && ($marker === ($res['status'] === 'simulated_gs_invoked'));
    $failures += $pass ? 0 : 1;
    $rows[] = [
        'fixture' => $file, 'content_kind' => $res['content_kind'] ?? '', 'accepted' => $res['accepted'],
        'status' => $res['status'], 'reason' => $res['reason'] ?? '', 'renderer' => $res['renderer'],
        'sim_marker' => $marker, 'expected_accepted' => $wantAccepted, 'expected_status' => $wantStatus,
        'pass' => $pass,
    ];
}

$out = [
    'executed_at_utc' => gmdate('c'), 'mode' => $mode, 'php' => PHP_VERSION,
    'imagick' => class_exists('Imagick') ? Imagick::getVersion()['versionString'] : null,
    'total' => count($rows), 'failed' => $failures, 'results' => $rows,
];
if ($jsonOnly) {
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
} else {
    printf("mode=%s php=%s imagick=%s\n", $mode, PHP_VERSION, $out['imagick'] ?? 'none');
    printf("%-20s %-11s %-9s %-22s %-30s %s\n", 'fixture', 'content', 'accepted', 'status', 'reason', 'result');
    foreach ($rows as $r) {
        printf("%-20s %-11s %-9s %-22s %-30s %s\n", $r['fixture'], $r['content_kind'], $r['accepted'] ? 'yes' : 'no',
            $r['status'], $r['reason'], $r['pass'] ? 'PASS' : 'FAIL');
    }
    printf("\n%d/%d matched expectations\n", count($rows) - $failures, count($rows));
}
exit($failures === 0 ? 0 : 1);
