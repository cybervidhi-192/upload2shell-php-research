# upload2shell-php-research

Defensive research lab for **Ghostscript "Upload2Shell" (CVE-2026-125396)** and how PHP upload/thumbnail pipelines
(ImageMagick/Imagick) can hand attacker-controlled files to Ghostscript.

**Authorised, local use only.** Loopback-only, no real exploit, no vulnerable renderer. The "vulnerable" configuration uses a harmless
simulator that never interprets file content. See `SECURITY.md`.

## Status of this repository
* Written from three retrieved sources (The Hacker News, pwn.ai research, Sophos advisory), see `docs/architecture.md`.
* **Not yet executed end-to-end.** At authoring time only the following were verified: shell script syntax, compose/Sigma YAML parsing, fixture
  generation, libmagic classification of fixtures, simulator behaviour. **PHP code was not linted or run, the Docker image was not built, detections were
  not tested against a SIEM.** `evidence/` contains no lab results until you run the guides. Reports and the blog mark every unexecuted result.

## Quick start
```bash
cp .env.example .env
docker compose up -d --build           # config A on 127.0.0.1:8081, config B on 127.0.0.1:8082
bash tests/processing-tests/run_pipeline_tests.sh
docker compose --profile tools run --rm inventory
```
Full steps: `docs/setup-guide.md`, `docs/testing-guide.md`.

## Map
| Path | Purpose |
|------|---------|
| `app/` | PHP app: upload, validation, storage, thumbnails, logs |
| `lab/` | Dockerfile, nginx, ImageMagick policies, php.ini variants |
| `poc/` | Safe pipeline test, renderer inventory, gs trace, simulator, fixtures, simulated telemetry |
| `tests/` | Upload (HTTP), MIME, processing, remediation tests |
| `detection/` | auditd, Sysmon for Linux, Sigma, Splunk, Elastic, YARA (all production-candidates) |
| `evidence/` | Screenshot plan, logs and results you generate |
| `reports/`, `blog/` | Assessment report, executive summary, technical blog (placeholders where unexecuted) |
| `docs/` | Architecture/threat model, setup, testing, detection, remediation |

Additions beyond the requested tree: `detection/sysmon/`, `detection/yara/`, `evidence/screenshots/SCREENSHOT_PLAN.md`, php.ini variants and a second ImageMagick policy in `lab/`.
