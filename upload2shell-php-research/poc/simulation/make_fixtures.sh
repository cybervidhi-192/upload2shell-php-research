#!/usr/bin/env bash
# Generates HARMLESS test artifacts. None contains exploit code. The "PostScript" fixtures only draw
# a line of text; their purpose is to exercise content-vs-extension handling and detection logic.
# usage: make_fixtures.sh <output-dir>
set -euo pipefail
out=${1:?output dir}; mkdir -p "$out"; cd "$out"

echo 'iVBORw0KGgoAAAANSUhEUgAAAAgAAAAIAQAAAADsdIMmAAAAIGNIUk0AAHomAACAhAAA+gAAAIDoAAB1MAAA6mAAADqYAAAXcJy6UTwAAAACYktHRAAB3YoTpAAAAAd0SU1FB+oLGAk1HCCXeVMAAAAMSURBVAjXY/jPgAIBP9AH+YjzhVIAAAAASUVORK5CYII=' | base64 -d > valid.png
echo '/9j/4AAQSkZJRgABAQAAAAAAAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/wAALCAAIAAgBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==' | base64 -d > valid.jpg

cat > valid.pdf <<'PDF'
%PDF-1.4
1 0 obj
<< /Type /Catalog /Pages 2 0 R >>
endobj
2 0 obj
<< /Type /Pages /Kids [3 0 R] /Count 1 >>
endobj
3 0 obj
<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 100] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>
endobj
4 0 obj
<< /Length 54 >>
stream
BT /F1 12 Tf 20 50 Td (Upload2Shell lab fixture) Tj ET
endstream
endobj
5 0 obj
<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>
endobj
xref
0 6
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000241 00000 n 
0000000345 00000 n 
trailer
<< /Size 6 /Root 1 0 R >>
startxref
415
%%EOF
PDF

# Benign PostScript / EPS with image-like names (content != extension)
printf '%%!PS-Adobe-3.0\n%%%%Title: harmless-fixture\n/Helvetica findfont 12 scalefont setfont\n72 720 moveto (lab fixture - harmless) show\nshowpage\n' > ps-named-png.png
printf '%%!PS-Adobe-3.0 EPSF-3.0\n%%%%BoundingBox: 0 0 100 20\n/Helvetica findfont 10 scalefont setfont\n5 5 moveto (lab fixture - harmless) show\n' > eps-named-jpg.jpg

# Other mismatch / hygiene cases
cp valid.pdf  pdf-named-png.png
cp valid.png  png-named-pdf.pdf
cp valid.png  shell.php.png
: > empty.png
printf 'just some text, not an image\n' > text-named-png.png
echo "fixtures written to $(pwd)"; ls -1
