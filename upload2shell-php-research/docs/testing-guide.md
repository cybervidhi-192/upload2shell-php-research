# Testing guide

All inputs are **harmless fixtures** produced by `poc/simulation/make_fixtures.sh`. The PostScript fixtures only draw a line of text.
Do not substitute other documents. Do not point these tests at anything but your local lab.

Run from the repo root after `docker compose up -d --build`.

| # | Command | Does | Expected | Evidence |
|---|---------|------|----------|----------|
| 1 | `bash poc/simulation/make_fixtures.sh /tmp/fx` | Writes valid + mismatched fixtures | 10 files listed | - |
| 2 | `bash tests/mime-tests/mime_matrix.sh` | Shows libmagic's content type per fixture | e.g. `ps-named-png.png -> application/postscript` | shot 6 |
| 3 | `bash tests/upload-tests/http_upload_tests.sh` | Uploads each fixture over HTTP to both configs | TSV table; writes `evidence/test-results/http-upload-*.tsv` | table |
| 4 | `bash tests/processing-tests/run_pipeline_tests.sh` | Runs `safe_pipeline_test.php` in both containers | `N/10 matched` per mode; JSON saved | shot 14 |
| 5 | `docker compose --profile tools run --rm gs-trace /srv/fixtures/valid.pdf` | **Permissive** policy: does ImageMagick exec `gs` for a harmless PDF? | prediction: `GHOSTSCRIPT_EXECED=yes` | shot 13 |
| 6 | `docker compose --profile tools run --rm gs-trace-hardened /srv/fixtures/valid.pdf` | Same, **hardened** policy | prediction: `no` | shot 13 |
| 7 | `docker compose --profile tools run --rm gs-trace /srv/fixtures/ps-named-png.png` | Does *content* (not name) pick the PS route? (harmless PS) | prediction: `yes`; this answers "does my app reach Ghostscript?" | log |
| 8 | `bash tests/remediation-tests/verify_hardening.sh` | Config checks + GS verdict | all PASS | shot 15 |

"Prediction" means untested expectation. Record what actually happens. If a prediction fails, that is a finding: write it up.

## Expected outcome per fixture (encoded in `poc/safe_pipeline_test.php`)

| Fixture | Config A (simulated, weak validation) | Config B (secure) |
|---------|---------------------------------------|-------------------|
| valid.png / valid.jpg | accepted, thumbnail | accepted, thumbnail |
| valid.pdf | accepted -> **simulated** gs | accepted, stored, no preview |
| ps-named-png.png, eps-named-jpg.jpg | accepted -> **simulated** gs, marker file | rejected `postscript_or_eps_content` |
| pdf-named-png.png | accepted -> **simulated** gs | rejected `extension_content_mismatch` |
| png-named-pdf.pdf | accepted, thumbnail (content is PNG) | rejected `extension_content_mismatch` |
| shell.php.png | accepted (weak check misses it), stored as `.dat` | rejected `executable_inner_extension` |
| empty.png, text-named-png.png | accepted, processing fails | rejected |

## Safely analysing the published research PoC

The only PoC in the sources is pwn.ai's `poc-native-write.pdf`. Per the researchers it changes a value inside the interpreter
and restores it, runs no shell command and touches no host files; on 10.08.0 it fails before the write. That is a statement by
the researchers, not something this repo verified. This repo neither bundles nor reproduces it.

1. **Read before running.** Review it as text; do not open it with a viewer/preview service. Note its SHA-256 and where you got it.
2. **Prefer not running it at all.** The fixtures here exercise the same pipeline entry points without any exploit.
3. If your authorised research requires a dynamic run: use a **throwaway VM or container** with no network (`--network none`),
   unprivileged user, read-only root, CPU/memory/PID limits, no mounted secrets, snapshot/destroy afterwards; run the
   *patched* version first and expect failure; keep it far away from the lab's app containers and from any shared host.
4. Never feed it to a service that is reachable from other machines, and never to systems you do not own or have written
   permission to test.
5. Record exact Ghostscript package versions and the verdict basis (`renderer_inventory.sh`) with the result.
