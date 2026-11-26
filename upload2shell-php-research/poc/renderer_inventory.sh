#!/usr/bin/env bash
# Renderer / dependency inventory. READ-ONLY: it never processes an untrusted file.
# The Ghostscript version string alone proves nothing (distros backport fixes), so the verdict combines:
#   (1) upstream version >= 10.08.0, or
#   (2) dpkg version >= a distro-published fixed build, or
#   (3) the package changelog naming the CVE.
# Fixed builds below come from pwn.ai (21 Nov 2026) / Debian tracker; re-check the trackers before trusting.
set -uo pipefail
CVE="CVE-2026-125396"
UPSTREAM_FIXED="10.08.0"
declare -A DISTRO_FIXED=(
  ["debian-13"]="10.05.1~dfsg-1+deb13u2"
  ["ubuntu-24.04"]="10.02.1~dfsg1-0ubuntu7.10"
  ["ubuntu-22.04"]="9.55.0~dfsg1-0ubuntu5.15"
)
. /etc/os-release 2>/dev/null || true
key="${ID:-unknown}-${VERSION_ID:-unknown}"

echo "== inventory_time_utc: $(date -u +%FT%TZ)"
echo "== os: ${PRETTY_NAME:-unknown} (key=$key)"
echo "== user: $(id)"

echo "== ghostscript binaries / libraries on this filesystem (bundled copies count!)"
find / -xdev \( -name 'gs' -o -name 'gs-*' -o -name 'libgs.so*' \) -type f -o -name 'libgs.so*' -type l 2>/dev/null | sort

gsbin=$(command -v gs || true)
upstream=""
if [ -n "$gsbin" ]; then
  upstream=$("$gsbin" --version 2>/dev/null)
  echo "== gs --version: $upstream ($gsbin)"
else
  echo "== gs: not installed"
fi

pkgver=""
if command -v dpkg-query >/dev/null; then
  pkgver=$(dpkg-query -W -f='${Version}' ghostscript 2>/dev/null || true)
  echo "== dpkg ghostscript: ${pkgver:-not installed}"
  dpkg-query -W -f='== dpkg libgs: ${Package} ${Version}\n' 'libgs*' 2>/dev/null | head
fi

basis="none"; verdict="UNVERIFIED"
if [ -n "$upstream" ] && dpkg --compare-versions "$upstream" ge "$UPSTREAM_FIXED" 2>/dev/null; then
  basis="upstream>=${UPSTREAM_FIXED}"; verdict="FIXED"
fi
if [ "$verdict" != "FIXED" ] && [ -n "$pkgver" ] && [ -n "${DISTRO_FIXED[$key]:-}" ] \
   && dpkg --compare-versions "$pkgver" ge "${DISTRO_FIXED[$key]}"; then
  basis="distro>=${DISTRO_FIXED[$key]}"; verdict="FIXED"
fi
for f in /usr/share/doc/ghostscript/changelog.Debian.gz /usr/share/doc/libgs10/changelog.Debian.gz; do
  if [ -r "$f" ] && zcat "$f" 2>/dev/null | grep -q "$CVE"; then
    echo "== changelog $f mentions $CVE"
    [ "$verdict" != "FIXED" ] && { basis="changelog-names-$CVE"; verdict="LIKELY_FIXED_VERIFY"; }
  fi
done
echo "== GS_VERDICT=$verdict  BASIS=$basis"
[ "$verdict" = "UNVERIFIED" ] && echo "== NOTE: UNVERIFIED does not mean vulnerable; check the vendor tracker for $CVE and rebuild/update."

echo "== ImageMagick"
if command -v magick >/dev/null; then magick -version | head -3; IM=magick
elif command -v convert >/dev/null; then convert -version | head -3; IM=convert; else IM=""; echo "not installed"; fi
if [ -n "$IM" ]; then
  echo "-- policy (coders/paths that matter):"
  ( magick -list policy 2>/dev/null || identify -list policy 2>/dev/null ) | grep -Ei 'coder|path|pattern|rights' | head -30
  echo "-- delegates that reference gs:"
  ( magick -list delegate 2>/dev/null || convert -list delegate 2>/dev/null ) | grep -i 'gs' | head
fi

echo "== PHP"
if command -v php >/dev/null; then
  php -v | head -1
  php -m | grep -Ei '^(imagick|gd|fileinfo)$' | sed 's/^/ext: /'
  php -r 'if(class_exists("Imagick")){echo "Imagick ext ".phpversion("imagick")." / ".Imagick::getVersion()["versionString"].PHP_EOL;}'
  php -r 'echo "disable_functions=".ini_get("disable_functions").PHP_EOL."open_basedir=".ini_get("open_basedir").PHP_EOL;'
else echo "php not installed"; fi
