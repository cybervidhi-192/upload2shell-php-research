#!/bin/sh
# SIMULATED Ghostscript. It is NOT Ghostscript and interprets NOTHING.
# It never reads the input file's content. It only records that "a renderer would have been
# reached" and drops a harmless marker file in a disposable lab directory.
# usage: gs-sim.sh <input-path> <marker-dir> <request-id>
set -eu
in=${1:?input}; dir=${2:?marker dir}; rid=${3:?request id}
case "$rid" in *[!0-9a-f]*|"") echo "bad request id" >&2; exit 2;; esac
[ ${#rid} -eq 16 ] || { echo "bad request id length" >&2; exit 2; }
[ -d "$dir" ] || { echo "marker dir missing" >&2; exit 3; }
m="$dir/marker-$rid.txt"
printf 'SIMULATED renderer reached at %s for request %s. No PostScript was interpreted.\n' \
  "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "$rid" > "$m"
printf '{"sim":"gs-sim","marker":"%s","input_bytes":%s}\n' "$m" "$(wc -c < "$in" | tr -d ' ')"
