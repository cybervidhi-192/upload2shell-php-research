#!/usr/bin/env bash
# End-to-end HTTP upload tests against the two loopback vhosts. Run from the repo root on the HOST.
# Generates fixtures locally, uploads each to both configurations, prints a comparison table and
# writes it to evidence/test-results/http-upload-<ts>.tsv (only if the requests actually ran).
set -uo pipefail
cd "$(dirname "$0")/../.."
[ -f .env ] && set -a && . ./.env && set +a
V=${PORT_VULNSIM:-8081}; S=${PORT_SECURE:-8082}; H=${BIND_ADDR:-127.0.0.1}
fx=$(mktemp -d); bash poc/simulation/make_fixtures.sh "$fx" >/dev/null
ts=$(date -u +%Y%m%dT%H%M%SZ); out=evidence/test-results/http-upload-$ts.tsv
printf 'fixture\tvulnsim_accepted\tvulnsim_status\tsecure_accepted\tsecure_status\tsecure_reason\n' | tee "$out"
for f in "$fx"/*; do
  n=$(basename "$f")
  case "$n" in *.pdf) t=application/pdf;; *.jpg) t=image/jpeg;; *) t=image/png;; esac
  j() { curl -sS -m 20 -F "file=@$f;type=$t;filename=$n" "http://$H:$1/upload.php?format=json" ; }
  rv=$(j "$V"); rs=$(j "$S")
  g() { printf '%s' "$1" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d.get('$2'))" 2>/dev/null || echo "ERR"; }
  printf '%s\t%s\t%s\t%s\t%s\t%s\n' "$n" "$(g "$rv" accepted)" "$(g "$rv" status)" "$(g "$rs" accepted)" "$(g "$rs" status)" "$(g "$rs" reason)" | tee -a "$out"
done
echo "saved: $out"
