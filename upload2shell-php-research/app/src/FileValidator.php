<?php
declare(strict_types=1);

/**
 * Two validators on purpose:
 *  - weak():   the common-but-insufficient pattern (extension allow-list + client-declared MIME).
 *  - strict(): content-based. Extension and declared MIME are treated as untrusted labels.
 *
 * Three things that are routinely confused:
 *  1. file extension      -> a label in the filename, attacker-controlled
 *  2. declared MIME type  -> $_FILES['type'], sent by the client, attacker-controlled
 *  3. actual content      -> magic bytes / structure; the only one that matches what a decoder will do
 */
final class FileValidator
{
    public const EXT_ALLOW = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    /** extension -> content kind it is allowed to contain */
    private const EXT_KIND = [
        'jpg' => 'jpeg', 'jpeg' => 'jpeg', 'png' => 'png',
        'gif' => 'gif', 'webp' => 'webp', 'pdf' => 'pdf',
    ];

    private const DECLARED_MIME_ALLOW = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf',
    ];

    /** Interpreter-ish tokens that have no business inside an image (heuristic, defense in depth only). */
    private const SUSPICIOUS_TOKENS = [
        '.forceput', '.putgstringcopy', '%pipe%', 'PermitFileWriting',
        'LockFilePermissions', '.currentpathcontrolstate',
    ];

    private const EXEC_EXT = ['php', 'phtml', 'phar', 'php5', 'php7', 'sh', 'pl', 'py', 'cgi'];

    /** @return array{ok:bool,reason:string} */
    public static function weak(string $clientName, string $declaredMime): array
    {
        $ext = self::finalExt($clientName);
        if (!in_array($ext, self::EXT_ALLOW, true)) {
            return ['ok' => false, 'reason' => 'extension_not_allowed'];
        }
        if (!in_array(strtolower($declaredMime), self::DECLARED_MIME_ALLOW, true)) {
            return ['ok' => false, 'reason' => 'declared_mime_not_allowed'];
        }
        return ['ok' => true, 'reason' => 'weak_checks_passed'];
    }

    /** @return array{ok:bool,reason:string,kind:string} */
    public static function strict(string $clientName, string $path): array
    {
        $ext  = self::finalExt($clientName);
        $kind = 'unknown';

        if (self::hasExecutableInnerExt($clientName)) {
            return ['ok' => false, 'reason' => 'executable_inner_extension', 'kind' => $kind];
        }
        if (!in_array($ext, self::EXT_ALLOW, true)) {
            return ['ok' => false, 'reason' => 'extension_not_allowed', 'kind' => $kind];
        }
        $size = @filesize($path);
        if ($size === false || $size === 0) {
            return ['ok' => false, 'reason' => 'empty_file', 'kind' => $kind];
        }

        $sn   = self::sniff($path);
        $kind = $sn['kind'];

        // Any PostScript/EPS signal is rejected outright, whatever the filename says.
        if ($kind === 'postscript') {
            return ['ok' => false, 'reason' => 'postscript_or_eps_content', 'kind' => $kind];
        }
        if ($kind === 'unknown') {
            return ['ok' => false, 'reason' => 'unrecognised_content', 'kind' => $kind];
        }
        if (self::EXT_KIND[$ext] !== $kind) {
            return ['ok' => false, 'reason' => 'extension_content_mismatch', 'kind' => $kind];
        }
        if (self::containsSuspiciousToken($path)) {
            return ['ok' => false, 'reason' => 'suspicious_interpreter_token', 'kind' => $kind];
        }
        if ($kind !== 'pdf') {
            $info = @getimagesize($path);
            if ($info === false) {
                return ['ok' => false, 'reason' => 'image_structure_invalid', 'kind' => $kind];
            }
            $map = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
            if (($map[$info[2]] ?? '') !== $kind) {
                return ['ok' => false, 'reason' => 'image_type_mismatch', 'kind' => $kind];
            }
        }
        return ['ok' => true, 'reason' => 'strict_checks_passed', 'kind' => $kind];
    }

    /**
     * Content sniffing that mimics what a *decoder* would believe, not what the name says.
     * @return array{kind:string,finfo:string}
     */
    public static function sniff(string $path): array
    {
        $head = (string) @file_get_contents($path, false, null, 0, 4096);
        $finfo = '';
        if (function_exists('finfo_open')) {
            $f = finfo_open(FILEINFO_MIME_TYPE);
            $finfo = $f ? (string) finfo_file($f, $path) : '';
        }

        // PostScript / EPS first: a polyglot that also looks like something else must still be rejected.
        if (str_starts_with($head, "\xC5\xD0\xD3\xC6")            // DOS EPS binary header
            || str_contains($head, '%!PS')
            || preg_match('/\A\s*%!/', $head) === 1) {
            return ['kind' => 'postscript', 'finfo' => $finfo];
        }
        if (str_starts_with($head, "\x89PNG\r\n\x1a\n")) {
            return ['kind' => 'png', 'finfo' => $finfo];
        }
        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return ['kind' => 'jpeg', 'finfo' => $finfo];
        }
        if (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
            return ['kind' => 'gif', 'finfo' => $finfo];
        }
        if (strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') {
            return ['kind' => 'webp', 'finfo' => $finfo];
        }
        if (strpos(substr($head, 0, 1024), '%PDF-') !== false) {
            return ['kind' => 'pdf', 'finfo' => $finfo];
        }
        return ['kind' => 'unknown', 'finfo' => $finfo];
    }

    public static function finalExt(string $name): string
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }

    private static function hasExecutableInnerExt(string $name): bool
    {
        $parts = explode('.', strtolower(basename($name)));
        array_shift($parts);   // drop base name
        array_pop($parts);     // drop final ext
        return count(array_intersect($parts, self::EXEC_EXT)) > 0;
    }

    private static function containsSuspiciousToken(string $path): bool
    {
        $buf = (string) @file_get_contents($path, false, null, 0, 1024 * 1024);
        foreach (self::SUSPICIOUS_TOKENS as $t) {
            if (stripos($buf, $t) !== false) {
                return true;
            }
        }
        return false;
    }
}
