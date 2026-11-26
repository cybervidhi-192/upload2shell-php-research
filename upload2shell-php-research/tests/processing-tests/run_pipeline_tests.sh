#!/usr/bin/env bash
# Runs the in-container pipeline test for BOTH configurations and stores JSON evidence on the host.
# Run from the repo root after `docker compose up -d --build`.
set -uo pipefail
cd "$(dirname "$0")/../.."
ts=$(date -u +%Y%m%dT%H%M%SZ); rc=0
for svc in app-vulnsim app-secure; do
  f=evidence/test-results/pipeline-$svc-$ts.json
  docker compose exec -T "$svc" php /srv/poc/safe_pipeline_test.php --json > "$f" || rc=1
  python3 - "$f" <<'PY'
import json,sys
d=json.load(open(sys.argv[1])); print(f"{sys.argv[1]}: mode={d['mode']} {d['total']-d['failed']}/{d['total']} matched")
PY
done
exit $rc
