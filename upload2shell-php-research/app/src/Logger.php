<?php
declare(strict_types=1);

/** Append-only JSON-lines logger. Every record carries a request id for correlation. */
final class Logger
{
    public function __construct(private string $file, private string $requestId, private string $mode)
    {
    }

    public function requestId(): string
    {
        return $this->requestId;
    }

    /** @param array<string,mixed> $ctx */
    public function event(string $event, array $ctx = []): void
    {
        $rec = [
            'ts'         => gmdate('c'),
            'request_id' => $this->requestId,
            'mode'       => $this->mode,
            'event'      => $event,
        ] + $ctx;
        $line = json_encode($rec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($line === false || @file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log((string) $line);
        }
    }

    /** Client-supplied names are untrusted: strip control chars, cap length. */
    public static function safeName(string $name): string
    {
        $name = preg_replace('/[^\x20-\x7E]/', '?', $name) ?? '';
        return substr($name, 0, 100);
    }

    /** @return list<string> last N raw log lines (for the UI) */
    public static function tail(string $file, int $n = 15): array
    {
        if (!is_readable($file)) {
            return [];
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        return array_slice($lines, -$n);
    }
}
