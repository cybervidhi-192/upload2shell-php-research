# Setup guide

Prerequisites: Docker Engine with Compose v2 (`docker compose`), `bash`, `curl`, `file`, `python3` on the host. Linux host
recommended (auditd steps). **Run only on a machine you are authorised to test.**

Run every command from the repository root unless stated.

| Step | Command | What it does | Expected output | Capture |
|------|---------|--------------|-----------------|---------|
| 1 | `cp .env.example .env` | Creates local config (loopback bind, limits, base image) | none | shot 1 |
| 2 | `docker compose config -q && echo OK` | Validates the compose file | `OK` | - |
| 3 | `docker compose build` | Builds the lab image (installs imagemagick, ghostscript, Imagick; bakes fixtures; installs hardened policy) | Ends with `naming to ... upload2shell-lab:local` | build log |
| 4 | `docker compose up -d` | Starts `app-vulnsim`, `app-secure`, `web` | 3 containers `running` | shot 2 |
| 5 | `docker compose ps` | Confirms loopback-only ports | `127.0.0.1:8081->8081`, `127.0.0.1:8082->8082` | shot 2 |
| 6 | `docker compose --profile tools run --rm inventory` | Renderer inventory, no network | `GS_VERDICT=` line with a `BASIS=` | shot 8 |
| 7 | open `http://127.0.0.1:8082/` and `:8081/` | UI for each configuration | mode banner differs | shot 3 |

Stop and wipe: `docker compose --profile tools --profile monitor down -v` (also removes log volumes; uploads are tmpfs).

## Troubleshooting

* **Base image tag not found** (`php:8.4-fpm-trixie`): pick a PHP-FPM tag built on Debian 13 and set `PHP_IMAGE` in `.env`.
  Do not use a bookworm tag (Debian 12 was listed vulnerable). This tag was not verified while preparing the repo.
* **`pecl install imagick` fails**: check `libmagickwand-dev` installed; try `pecl install imagick` interactively inside a build
  shell; check Imagick supports your PHP minor version. Confirm with `docker compose exec app-secure php -m | grep imagick`.
* **`Class "Imagick" not found`**: the extension is not enabled; ensure `docker-php-ext-enable imagick` ran; the app then falls back to GD,
  which changes `renderer` in results.
* **Policy not taking effect**: `magick -list policy` must show your rules. Debian ships policies under `/etc/ImageMagick-7/` (or -6);
  the Dockerfile copies to whichever exists. If `magick` is missing use `identify -list policy`.
* **`open_basedir` errors in `app-secure` logs**: extend the list in `lab/php-secure.ini` for the path named in the error.
* **Permission denied writing logs/tmpfs**: tmpfs mounts are `uid=33`; the log volume inherits `/var/log/lab` (owner 33). If you
  changed the user, align uids.
* **`proc_open` disabled in vuln-sim?** it should be enabled there; check `lab/php-vulnsim.ini` is mounted (`php -i | grep disable_functions`).
* **Port in use**: change `PORT_VULNSIM`/`PORT_SECURE` in `.env`.
* **Ghostscript questions**: `docker compose --profile tools run --rm inventory` lists all `gs`/`libgs` on the image and the verdict basis.
