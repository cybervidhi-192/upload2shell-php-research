# Elastic detections -- PRODUCTION-CANDIDATE, NOT VALIDATED IN THIS LAB

Field names follow ECS as produced by Elastic Defend / Auditbeat. Check yours before enabling.

## 1. Ghostscript started by web, PHP, ImageMagick or CUPS parent (KQL, baseline)
```
event.category : "process" and event.type : "start" and process.name : ("gs" or "gsc") and
process.parent.name : ("php-fpm*" or "apache2" or "httpd" or "nginx" or "convert" or "magick" or "cupsd" or "gstopdf")
```

## 2. Shell spawned by renderer or web-facing process (EQL, high fidelity)
```
process where event.type == "start" and
  process.name in ("sh", "bash", "dash") and
  process.parent.name in ("gs", "gsc", "convert", "magick", "php-fpm", "php-fpm8.4", "apache2", "httpd", "nginx")
```

## 3. Upload landing followed by renderer execution within 30s (EQL sequence)
```
sequence by host.id with maxspan=30s
  [ file where event.action in ("creation", "created") and
      file.path : ("/srv/uploads/*", "/var/www/*/uploads/*", "/var/www/*/wp-content/uploads/*") and
      process.name : ("php-fpm*", "nginx", "apache2", "httpd") ]
  [ process where event.type == "start" and process.name in ("gs", "gsc") ]
```
Expected noise: any PDF thumbnailing workflow. Pair with rule 4 or with the app-log rule below.

## 4. Renderer or PHP process writes a server-side script file (EQL)
```
file where event.action in ("creation", "created", "overwrite") and
  process.name in ("gs", "convert", "magick", "php-fpm", "php-fpm8.4") and
  file.path : ("/var/www/*", "/srv/app/*") and
  file.extension in ("php", "phtml", "phar", "sh", "pl", "py")
```

## 5. PostScript/EPS content under an image or PDF name (KQL on the lab app log)
```
event : "validation" and content_kind : "postscript" and ext : ("png" or "jpg" or "jpeg" or "gif" or "webp" or "pdf")
```

## 6. Repeated processing failures (threshold rule)
Query: `event : "processing_failed"` -- Threshold: >= 10 per `host.name` over 5m.

## 7. Abnormal thumbnail generation (ES|QL, run as scheduled query)
```
FROM lab-app-*
| WHERE event == "thumbnail_created"
| STATS n = COUNT(*) BY host.name, bucket = BUCKET(@timestamp, 5 minutes)
| WHERE n >= 20
```
Prefer a machine-learning job for a real baseline; the fixed threshold is a placeholder.
