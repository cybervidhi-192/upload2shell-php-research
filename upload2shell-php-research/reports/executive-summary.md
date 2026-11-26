# Executive summary: Ghostscript "Upload2Shell" (CVE-2026-125396)

**Status: draft. Our own lab testing has not yet been run; items below are from published sources unless marked.**

**What it is.** A flaw in Ghostscript, a document/image rendering tool many servers use behind the scenes, lets a specially crafted file escape the program's safety sandbox and run commands
on the server, as the low-privilege account doing the rendering. It is fixed in Ghostscript 10.08.0 (8 September 2026). No exploitation in the wild had been reported at publication.

**Why it matters to us.** Our PHP applications that accept uploads may pass files to ImageMagick/Imagick, which can pass them to Ghostscript, even when the file is named `.png`, `.jpg` or `.pdf`.
Researchers demonstrated this through web uploads, email and print queues in about ten products.

**What we did.** Built an isolated, loopback-only lab with a simulated vulnerable path and a hardened path, harmless test files, detection rules and a validation checklist. No exploit code is included.

**What we need to do.**
1. Inventory every system and container image that contains Ghostscript or processes uploads (`poc/renderer_inventory.sh`).
2. Update Ghostscript to a fixed build, confirming backports by evidence, not version number; rebuild container images.
3. Deny PostScript/EPS/PDF handling in ImageMagick where not needed; validate file *content* before any processing; isolate renderers.
4. Enable the detection rules after tuning.

**Decision needed:** approve the inventory and the patch window. Risk rating per application will be added after the inventory `[PENDING]`.
