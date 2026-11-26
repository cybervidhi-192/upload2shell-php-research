#!/usr/bin/env bash
# Extension vs declared MIME vs real content, using libmagic (`file`) and ImageMagick's identify.
# Shows why neither the filename nor the client's Content-Type can be trusted.
# Run from the repo root on the HOST (needs `file`; `identify` optional).
set -uo pipefail
cd "$(dirname "$0")/../.."
fx=$(mktemp -d); bash poc/simulation/make_fixtures.sh "$fx" >/dev/null
printf '%-20s %-6s %-48s\n' fixture ext 'libmagic (real content)'
for f in "$fx"/*; do
  printf '%-20s %-6s %-48s\n' "$(basename "$f")" "${f##*.}" "$(file -b --mime-type "$f")"
done
