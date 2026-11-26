<?php
declare(strict_types=1);

/**
 * Thumbnail / conversion workflow with two architectures.
 *
 *  vulnerable-sim : mimics a naive pipeline where the DECODER picks a handler from CONTENT.
 *                   If content looks like PostScript/PDF, the code path that WOULD reach Ghostscript is
 *                   replaced by a harmless simulator (gs-sim.sh) that only logs and drops a marker file.
 *                   No PostScript is ever interpreted. No real vulnerable renderer is present.
 *  secure         : PS/EPS was already rejected. Raster formats are decoded with an EXPLICIT coder
 *                   prefix (e.g. "png:/path") so content cannot select a different coder, under a
 *                   policy.xml that denies PS/EPS/PDF/XPS coders. PDFs are stored, not rendered, here.
 */
final class ImageProcessor
{
    /** @param array<string,mixed> $cfg */
    public function __construct(private array $cfg, private Logger $log)
    {
    }

    /** @return array{status:string,thumb:?string,renderer:string} */
    public function process(string $storedPath, string $id): array
    {
        return $this->cfg['mode'] === 'vulnerable-sim'
            ? $this->naive($storedPath, $id)
            : $this->hardened($storedPath, $id);
    }

    /** @return array{status:string,thumb:?string,renderer:string} */
    private function naive(string $path, string $id): array
    {
        $kind = FileValidator::sniff($path)['kind'];   // decoder trusts content, like ImageMagick's magic-byte probing
        if ($kind === 'postscript' || $kind === 'pdf') {
            $this->log->event('gs_entry_point_reached', [
                'id' => $id, 'content_kind' => $kind, 'simulated' => true,
                'note' => 'In a real unpatched pipeline a delegate could hand this file to Ghostscript here.',
            ]);
            return $this->runSimulator($path, $id);
        }
        return $this->raster($path, $id, null);
    }

    /** @return array{status:string,thumb:?string,renderer:string} */
    private function hardened(string $path, string $id): array
    {
        $kind = FileValidator::sniff($path)['kind'];
        if ($kind === 'pdf') {
            $this->log->event('pdf_preview_skipped', ['id' => $id, 'reason' => 'pdf rendering is not done in the web tier']);
            return ['status' => 'stored_no_thumbnail', 'thumb' => null, 'renderer' => 'none'];
        }
        if (!in_array($kind, ['png', 'jpeg', 'gif', 'webp'], true)) {
            $this->log->event('processing_refused', ['id' => $id, 'content_kind' => $kind]);
            return ['status' => 'refused', 'thumb' => null, 'renderer' => 'none'];
        }
        return $this->raster($path, $id, $kind);
    }

    /** @return array{status:string,thumb:?string,renderer:string} */
    private function raster(string $path, string $id, ?string $forcedCoder): array
    {
        $thumb = rtrim((string) $this->cfg['thumb_dir'], '/') . '/' . $id . '.png';
        $px = (int) $this->cfg['thumb_px'];
        try {
            if (class_exists('Imagick')) {
                $this->limitImagick();
                $im = new Imagick();
                // Explicit coder prefix pins the decoder. Without it, content decides.
                $im->readImage(($forcedCoder !== null ? $forcedCoder . ':' : '') . $path . '[0]');
                $im->setImageFormat('png');
                $im->thumbnailImage($px, $px, true);
                $im->stripImage();
                $im->writeImage('png:' . $thumb);
                $im->clear();
                $renderer = 'imagick' . ($forcedCoder !== null ? '+explicit-coder' : '');
            } elseif (function_exists('imagecreatefromstring')) {
                $src = @imagecreatefromstring((string) file_get_contents($path));
                if ($src === false) {
                    throw new RuntimeException('GD could not decode');
                }
                $dst = imagescale($src, $px);
                imagepng($dst, $thumb);
                $renderer = 'gd';
            } else {
                throw new RuntimeException('no imaging backend');
            }
            @chmod($thumb, 0640);
            $this->log->event('thumbnail_created', ['id' => $id, 'renderer' => $renderer]);
            return ['status' => 'thumbnail_created', 'thumb' => $id, 'renderer' => $renderer];
        } catch (Throwable $e) {
            $this->log->event('processing_failed', ['id' => $id, 'error' => substr($e->getMessage(), 0, 200)]);
            return ['status' => 'processing_failed', 'thumb' => null, 'renderer' => 'error'];
        }
    }

    private function limitImagick(): void
    {
        foreach ([
            'RESOURCETYPE_MEMORY' => 128 * 1024 * 1024,
            'RESOURCETYPE_MAP'    => 256 * 1024 * 1024,
            'RESOURCETYPE_TIME'   => 10,
        ] as $const => $val) {
            if (defined("Imagick::$const")) {
                Imagick::setResourceLimit(constant("Imagick::$const"), $val);
            }
        }
    }

    /** @return array{status:string,thumb:?string,renderer:string} */
    private function runSimulator(string $path, string $id): array
    {
        $sim = (string) $this->cfg['sim_renderer'];
        if (!is_executable($sim) || !function_exists('proc_open')) {
            $this->log->event('simulator_unavailable', ['id' => $id]);
            return ['status' => 'simulator_unavailable', 'thumb' => null, 'renderer' => 'sim'];
        }
        // Argument array => no shell involved.
        $proc = proc_open([$sim, $path, (string) $this->cfg['marker_dir'], $this->log->requestId()],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($proc)) {
            return ['status' => 'simulator_failed', 'thumb' => null, 'renderer' => 'sim'];
        }
        $out = stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $rc = proc_close($proc);
        $this->log->event('simulated_renderer_finished', ['id' => $id, 'rc' => $rc, 'out' => substr((string) $out, 0, 300)]);
        return ['status' => $rc === 0 ? 'simulated_gs_invoked' : 'simulator_failed', 'thumb' => null, 'renderer' => 'simulated-gs'];
    }
}
