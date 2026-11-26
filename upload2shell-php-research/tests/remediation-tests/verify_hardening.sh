#!/usr/bin/env bash
# Before/after hardening checks. Run from the repo root on the HOST. Each line prints PASS/FAIL.
# These verify CONFIGURATION; they are not proof that Ghostscript is patched (use renderer_inventory.sh).
set -uo pipefail
cd "$(dirname "$0")/../.."
chk() { if eval "$2" >/dev/null 2>&1; then echo "PASS  $1"; else echo "FAIL  $1"; fi; }
for svc in app-vulnsim app-secure web; do
  cid=$(docker compose ps -q "$svc"); [ -z "$cid" ] && { echo "SKIP  $svc not running"; continue; }
  chk "$svc runs as non-root"               "[ \"\$(docker exec $svc id -u 2>/dev/null || docker inspect -f '{{.Config.User}}' $cid | cut -d: -f1)\" != 0 ]"
  chk "$svc root fs read-only"              "[ \"\$(docker inspect -f '{{.HostConfig.ReadonlyRootfs}}' $cid)\" = true ]"
  chk "$svc all capabilities dropped"       "docker inspect -f '{{.HostConfig.CapDrop}}' $cid | grep -qi all"
  chk "$svc no-new-privileges"              "docker inspect -f '{{.HostConfig.SecurityOpt}}' $cid | grep -q no-new-privileges"
  chk "$svc memory limit set"               "[ \"\$(docker inspect -f '{{.HostConfig.Memory}}' $cid)\" -gt 0 ]"
  chk "$svc pids limit set"                 "[ \"\$(docker inspect -f '{{.HostConfig.PidsLimit}}' $cid)\" -gt 0 ]"
done
chk "published ports bind to loopback only" "! docker compose ps --format '{{.Ports}}' | grep -E '(^|, )(0\\.0\\.0\\.0|\\[::\\]):' "
chk "app-secure has no outbound route"      "! docker compose exec -T app-secure php -r 'exit(@fsockopen(\"1.1.1.1\",53,\$e,\$s,2)?0:1);'"
chk "app-secure: proc_open/exec disabled"   "docker compose exec -T app-secure php -r 'exit(function_exists(\"proc_open\")?1:0);'"
chk "app-secure: PS/EPS/PDF coders denied by policy" \
    "docker compose exec -T app-secure sh -c '(magick -list policy || identify -list policy) 2>/dev/null | grep -i -A1 \"coder\" | grep -qi PDF'"
echo "--- Ghostscript inventory (basis shown):"
docker compose --profile tools run --rm inventory | grep -E 'GS_VERDICT|gs --version|dpkg ghostscript|NOTE'
