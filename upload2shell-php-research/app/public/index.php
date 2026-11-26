<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Logger.php';
$cfg = require __DIR__ . '/../config/config.php';
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; form-action 'self'");
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$sim = $cfg['mode'] === 'vulnerable-sim';
?><!doctype html><meta charset="utf-8"><title>Upload2Shell lab</title>
<body style="font-family:sans-serif;max-width:52rem;margin:2rem auto">
<h1>Upload2Shell research lab</h1>
<p>Mode: <b><?= $e($cfg['mode']) ?></b> &mdash; <?= $sim
    ? 'SIMULATED vulnerable processing architecture. A harmless simulator stands in for Ghostscript.'
    : 'SECURED processing architecture (strict validation, explicit coders, hardened policy).' ?></p>
<p>Localhost-only authorised lab. Do not expose.</p>
<form action="upload.php" method="post" enctype="multipart/form-data">
  <input type="file" name="file" required> <button>Upload</button>
</form>
<h2>Recent processing events</h2>
<pre style="white-space:pre-wrap;font-size:12px"><?php foreach (Logger::tail((string) $cfg['log_file'], 15) as $l) { echo $e($l), "\n"; } ?></pre>
</body>
