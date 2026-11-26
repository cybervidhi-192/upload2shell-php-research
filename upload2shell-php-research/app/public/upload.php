<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/UploadHandler.php';
$cfg = require __DIR__ . '/../config/config.php';

header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; form-action 'self'");

// GET ?thumb=<id>: serve a generated thumbnail (id is a strict hex token; no path input).
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['thumb'])) {
    $id = (string) $_GET['thumb'];
    $file = rtrim((string) $cfg['thumb_dir'], '/') . '/' . $id . '.png';
    if (preg_match('/^[0-9a-f]{16}$/', $id) !== 1 || !is_file($file)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/png');
    header('Content-Disposition: inline; filename="thumb.png"');
    readfile($file);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST only');
}

$log = new Logger((string) $cfg['log_file'], bin2hex(random_bytes(8)), (string) $cfg['mode']);
$result = isset($_FILES['file']) && is_array($_FILES['file'])
    ? (new UploadHandler($cfg, $log))->handle($_FILES['file'])
    : ['accepted' => false, 'reason' => 'no_file', 'status' => 'rejected'];

if (($_GET['format'] ?? '') === 'json' || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
    header('Content-Type: application/json');
    echo json_encode($result, JSON_UNESCAPED_SLASHES);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?><!doctype html><meta charset="utf-8"><title>Upload result</title>
<body style="font-family:sans-serif;max-width:46rem;margin:2rem auto">
<h1>Upload result <small>(<?= $e($cfg['mode']) ?>)</small></h1>
<?php if (!empty($result['simulation'])): ?><p><b>SIMULATION:</b> no real vulnerable renderer exists in this configuration.</p><?php endif; ?>
<table border="1" cellpadding="4">
<?php foreach ($result as $k => $v): ?><tr><th><?= $e($k) ?></th><td><?= $e(is_bool($v) ? ($v ? 'true' : 'false') : $v) ?></td></tr><?php endforeach; ?>
</table>
<?php if (!empty($result['thumb'])): ?><p><img src="upload.php?thumb=<?= $e($result['thumb']) ?>" alt="thumbnail"></p><?php endif; ?>
<p><a href="/">Back</a></p></body>
