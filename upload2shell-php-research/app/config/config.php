<?php
declare(strict_types=1);

// All values come from the environment so one image can run both lab configurations.
return [
    // 'vulnerable-sim' = naive pipeline, SIMULATED renderer (never a real vulnerable gs)
    // 'secure'         = strict validation + explicit-coder Imagick + hardened policy
    'mode'         => getenv('PIPELINE_MODE') ?: 'secure',
    'upload_dir'   => getenv('UPLOAD_DIR')   ?: '/srv/uploads',
    'thumb_dir'    => getenv('THUMB_DIR')    ?: '/srv/thumbs',
    'marker_dir'   => getenv('MARKER_DIR')   ?: '/srv/lab-markers',
    'log_file'     => getenv('LOG_FILE')     ?: '/var/log/lab/app.jsonl',
    'sim_renderer' => getenv('SIM_RENDERER') ?: '/opt/lab/sim/gs-sim.sh',
    'max_bytes'    => 5 * 1024 * 1024,
    'thumb_px'     => 256,
];
