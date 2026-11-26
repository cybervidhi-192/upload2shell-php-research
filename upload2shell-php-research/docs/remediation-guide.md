# Remediation and retesting guide

Priority order, with the source for each point.

1. **Update Ghostscript to a fixed build** (>= 10.08.0 upstream, or a distro package that carries the fix). The only real fix. (Sophos; pwn.ai)
   * Debian 13: `10.05.1~dfsg-1+deb13u2` or later; Ubuntu per USN-8949-1; Debian 12 was listed vulnerable as of 12 Nov 2026. Re-check trackers.
   * Do not rely on the version string: distributions backport. Combine version, vendor tracker and package changelog (`poc/renderer_inventory.sh` does).
2. **Update where Ghostscript actually lives.** Host updates do not fix copies inside container images or app bundles; rebuild images and
   inventory every `gs`/`libgs` (`find / -xdev -name 'libgs.so*' -o -name gs`). (THN; pwn.ai)
3. **Patch the application layer too**: e.g. WordPress 7.0.4 / 6.9.7 and backports (CVE-2026-65640) address a different point of the chain. (pwn.ai; THN)
4. **Stop untrusted PS/EPS/PDF reaching Ghostscript**: ImageMagick policy denying `PS,PS2,PS3,EPS,EPSI,EPSF,EPI,EPT,PDF,XPS,PCL`
   (`lab/imagemagick-policy.xml`); explicit coder prefixes (`png:`) so content cannot choose the coder; validate **content before** any thumbnailing
   (Roundcube lesson). Sophos: mitigations are temporary and not validated by them.
5. **Isolate rendering**: dedicated worker; non-root; no network; read-only rootfs; `cap_drop: ALL`; seccomp/AppArmor (one AppArmor profile stopped a shell
   in the researchers' test); CPU/memory/time limits; no secrets mounted; separate account with no write access to application code. `-dSAFER` alone is not enough.
6. **Reduce exposure**: authenticate print queues (CUPS anonymous IPP was an entry point); disallow anonymous uploads where unnecessary; do not render PDFs/EPS in the web tier.
7. **Detect**: `docs/detection-guide.md`.

## Retest procedure (fill in with real results)

| Check | Command | Pass criterion | Result (date, operator, evidence file) |
|-------|---------|----------------|-----------------------------------------|
| GS inventory | `docker compose --profile tools run --rm inventory` | `GS_VERDICT=FIXED` or `LIKELY_FIXED_VERIFY` with documented basis; no stray `gs`/`libgs` | _not yet run_ |
| Fixtures, secure config | `bash tests/processing-tests/run_pipeline_tests.sh` | `app-secure`: 10/10 matched | _not yet run_ |
| Policy | `docker compose exec app-secure sh -c 'magick -list policy'` | PS/EPS/PDF/XPS coders `none` | _not yet run_ |
| Delegate reach | `gs-trace-hardened` on `valid.pdf` and `ps-named-png.png` | `GHOSTSCRIPT_EXECED=no` | _not yet run_ |
| Hardening | `bash tests/remediation-tests/verify_hardening.sh` | all PASS | _not yet run_ |
| Detections | replay lab events through SIEM | rules 2 and 5 fire on their intended events | _not yet run_ |

## Before / after matrix (to complete)

| Control | Before (config A / permissive) | After (config B / hardened) | Evidence |
|---------|-------------------------------|-----------------------------|----------|
| Ghostscript version + verdict basis | _record_ | _record_ | inventory output |
| Distro backport check | _record_ | _record_ | changelog / tracker |
| PHP dependency inventory (`php -m`, Imagick version) | _record_ | _record_ | inventory output |
| ImageMagick delegate / policy | _record_ | _record_ | `magick -list policy` |
| Upload validation outcomes | simulated accepts PS-as-PNG | rejects | pipeline JSON |
| Renderer isolation | n/a (sim) | no network, non-root, ro rootfs | verify_hardening |
| App permissions | tmpfs noexec uploads | same | `docker inspect` |
| Container image dependencies | _record_ | _record_ | `docker history`, `inventory` |
| Patched vs unpatched behaviour | **not testable here by design** (no vulnerable gs shipped) | patched gs only | n/a |
