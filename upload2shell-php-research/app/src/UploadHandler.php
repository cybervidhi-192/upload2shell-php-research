<?php
declare(strict_types=1);

require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/FileValidator.php';
require_once __DIR__ . '/ImageProcessor.php';

/** Orchestrates: receive -> validate -> store (non-executable, random name) -> process -> log. */
final class UploadHandler
{
    /** @param array<string,mixed> $cfg */
    public function __construct(private array $cfg, private Logger $log)
    {
    }

    /**
     * @param array<string,mixed> $f  a $_FILES entry (name,type,tmp_name,error,size)
     * @return array<string,mixed>
     */
    public function handle(array $f): array
    {
        $name = Logger::safeName((string) ($f['name'] ?? ''));
        $declared = (string) ($f['type'] ?? '');
        $tmp = (string) ($f['tmp_name'] ?? '');
        $id = $this->log->requestId();

        $this->log->event('upload_received', ['name' => $name, 'declared_mime' => $declared, 'size' => (int) ($f['size'] ?? 0)]);

        if ((int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->reject($name, 'upload_error_' . (int) ($f['error'] ?? -1));
        }
        $isUpload = PHP_SAPI === 'cli' ? is_file($tmp) : is_uploaded_file($tmp);
        if (!$isUpload) {
            return $this->reject($name, 'not_an_uploaded_file');
        }
        if ((int) filesize($tmp) > (int) $this->cfg['max_bytes']) {
            return $this->reject($name, 'too_large');
        }

        $sha = hash_file('sha256', $tmp) ?: '';
        $sn = FileValidator::sniff($tmp);

        if ($this->cfg['mode'] === 'vulnerable-sim') {
            $v = FileValidator::weak($name, $declared);
        } else {
            $v = FileValidator::strict($name, $tmp);
        }

        // Record the extension / declared-MIME / content triple: the key observation for this research.
        $this->log->event('validation', [
            'name' => $name, 'sha256' => $sha, 'ext' => FileValidator::finalExt($name),
            'declared_mime' => $declared, 'finfo_mime' => $sn['finfo'], 'content_kind' => $sn['kind'],
            'accepted' => $v['ok'], 'reason' => $v['reason'],
        ]);
        if (!$v['ok']) {
            return $this->reject($name, $v['reason'], $sha, $sn['kind']);
        }

        // Random name + neutral suffix, outside the web root, on a noexec mount.
        $dest = rtrim((string) $this->cfg['upload_dir'], '/') . '/' . $id . '.dat';
        $moved = PHP_SAPI === 'cli' ? copy($tmp, $dest) : move_uploaded_file($tmp, $dest);
        if (!$moved) {
            return $this->reject($name, 'store_failed', $sha, $sn['kind']);
        }
        @chmod($dest, 0640);
        $this->log->event('stored', ['id' => $id, 'sha256' => $sha]);

        $res = (new ImageProcessor($this->cfg, $this->log))->process($dest, $id);
        return [
            'accepted' => true, 'id' => $id, 'name' => $name, 'sha256' => $sha,
            'content_kind' => $sn['kind'], 'reason' => $v['reason'],
            'status' => $res['status'], 'renderer' => $res['renderer'], 'thumb' => $res['thumb'],
            'simulation' => $this->cfg['mode'] === 'vulnerable-sim',
        ];
    }

    /** @return array<string,mixed> */
    private function reject(string $name, string $reason, string $sha = '', string $kind = ''): array
    {
        $this->log->event('upload_rejected', ['name' => $name, 'reason' => $reason, 'sha256' => $sha, 'content_kind' => $kind]);
        return ['accepted' => false, 'name' => $name, 'reason' => $reason, 'content_kind' => $kind,
                'status' => 'rejected', 'renderer' => 'none', 'thumb' => null,
                'simulation' => $this->cfg['mode'] === 'vulnerable-sim'];
    }
}
