#!/usr/bin/env bash
# Answers ONE question: does converting <file> make ImageMagick exec Ghostscript?
# Use ONLY harmless fixtures (valid.pdf, ps-named-png.png ...). Runs in an offline container.
# The ImageMagick policy is baked into the image (gs-trace = permissive, gs-trace-hardened = hardened),
# so the effective policy is printed as part of the evidence.
# usage: trace_gs_invocation.sh <file> [coder-prefix]
set -uo pipefail
f=${1:?file}; prefix=${2:-}
IM=$(command -v magick || command -v convert) || { echo "no ImageMagick"; exit 2; }
echo "== effective coder policy:"
( "$IM" -list policy 2>/dev/null || identify -list policy 2>/dev/null ) | grep -Ei -B1 -A2 'domain: Coder' | head -12
out=/tmp/trace.$$
strace -f -qq -e trace=execve -s 160 -o "$out" "$IM" "${prefix:+$prefix:}${f}[0]" "png:/tmp/trace-out.png" 2>/tmp/im.err
rc=$?
echo "== input=$(basename "$f") prefix=${prefix:-none} im_exit=$rc"
if grep -Eq 'execve\("[^"]*/(gs|gsc|gs-[a-z]+)"' "$out"; then
  echo "GHOSTSCRIPT_EXECED=yes"; grep -E 'execve\("[^"]*/gs' "$out" | head -3
else
  echo "GHOSTSCRIPT_EXECED=no"
fi
echo "== im stderr (first 300 bytes):"; head -c 300 /tmp/im.err; echo
