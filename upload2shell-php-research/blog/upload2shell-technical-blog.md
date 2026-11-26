---
title: "Upload2Shell: Investigating Ghostscript CVE-2026-125396 Through PHP File Upload and Image Processing Pipelines"
status: "publication-ready EXCEPT the placeholders marked [INSERT RESULT]. Do not publish until each is filled with real output."
---

# Upload2Shell: Investigating Ghostscript CVE-2026-125396 Through PHP File Upload and Image Processing Pipelines

## Introduction
The most dangerous part of an upload feature is often not the upload; it is what runs afterwards. In November 2026 researchers at pwn.ai showed that a flaw in Ghostscript could be
reached through ordinary thumbnail, preview and print features in roughly ten common applications. We built an isolated lab to understand what that means for PHP applications,
without writing or running an exploit.

## Vulnerability background
CVE-2026-125396 ("Upload2Shell") is, per pwn.ai, a use-after-free in Ghostscript's Type 1 font loader. A crafted PostScript or PDF can use it to defeat `-dSAFER`, the interpreter's sandbox,
and run commands as the rendering process's account. Artifex fixed it in 10.08.0 on 8 September 2026. The CVE is scored 8.5 (CVSS 4.0) with a *local* vector, but the researchers reached it from the
network through upload, email and print paths. At publication, nobody had reported exploitation in the wild.
Two points worth internalising: PostScript is a programming language, so rendering it means running a program; and `-dSAFER` is enforced by checks inside the interpreter, not by the kernel.
Sophos' advisory is blunt: `-dSAFER` alone does not protect against this vulnerability.

## Attack-surface analysis
The app does not need to call `gs`. The researchers observed `PHP Imagick::readImage()` on ImageMagick 6.9.12-98 selecting PostScript from file *content* and delegating to Ghostscript, even when the name ended in `.pdf`.
PHP GD, OpenCV, prebuilt Sharp, Jimp, Java ImageIO and Go's decoders did not reach Ghostscript in their tests, while Pillow, imageio, libvips (build-dependent) and Qt's EPS plugin could.
Order of operations matters too: a type check *after* thumbnail generation gives the renderer the first look.

Three things get confused: the **extension** (filename, attacker-controlled), the **declared MIME type** (client header, attacker-controlled) and the **content** (what the decoder actually believes).

## PHP and ImageMagick architecture
```
nginx -> PHP-FPM -> validate -> store -> Imagick::readImage -> coder chosen from content -> delegate -> gs
```
Ghostscript can also be linked as a library, in which case no `gs` process appears, so grepping application code or watching process trees can miss it.

## Controlled laboratory setup
Docker Compose, Debian 13 base (where a fix is published), PHP-FPM, nginx, ImageMagick, Imagick, Ghostscript. Published ports bind to 127.0.0.1; renderers sit on an `internal` network with no outbound route;
containers run as non-root with read-only root filesystems, dropped capabilities and CPU/memory/PID limits; uploads land on a `noexec` tmpfs separate from code.
There is deliberately **no vulnerable Ghostscript** in the lab. Versions used: **[INSERT RESULT: inventory output]**.

## Safe PoC demonstration
We run ten harmless fixtures (valid files, extension/content mismatches, benign PostScript/EPS named like images, a double extension, an empty file, plain text) through two configurations:
**A**, a naive pipeline where anything that *looks like* PostScript/PDF is sent to a simulator that only logs and drops a marker file; and **B**, a hardened pipeline (content validation, explicit coders, policy denying PS/EPS/PDF/XPS, no PDF rendering in the web tier).
Config A shows *where* Ghostscript would be reached; it is a simulation and is labelled as one everywhere. Observed outcomes: **[INSERT RESULT: pipeline JSON summary for both modes]**.
We also trace whether ImageMagick executes `gs` for a harmless PDF under a permissive versus a hardened policy: **[INSERT RESULT: gs-trace output]**.

## Screenshot walkthrough
**[INSERT: screenshots 01-15 with captions from `evidence/screenshots/SCREENSHOT_PLAN.md`, only for commands you actually ran.]**

## Threat hunting
Signals worth collecting: PostScript content under image/PDF extensions; `gs` processes (baseline them); `convert`/`magick`/PHP-FPM as parents of `gs`; shells whose parent is a renderer or web process (highest fidelity);
script files created by renderer accounts in web directories; failure bursts; and an upload followed by renderer activity for the same request. Remember that a library-linked Ghostscript produces no process event.

## Detection engineering
The repo includes auditd rules, a Sysmon for Linux config, Sigma rules (with correlations), Splunk SPL, Elastic KQL/EQL/ES|QL and YARA, mapped to ATT&CK T1190, T1036.008, T1211, T1059.004 and T1505.003.
They are production-*candidates*: syntax-checked, not yet measured against real telemetry. Results of replaying them: **[INSERT RESULT]**.

## Remediation
1. Update Ghostscript to 10.08.0 or a distro build with the fix, and verify backports via tracker and changelog, not the version string.
2. Update the copy the application really uses: container images and bundles are not fixed by host updates.
3. Patch the application layer (e.g. WordPress 7.0.4 for its separate CVE-2026-65640).
4. Deny PS/EPS/PDF coders in ImageMagick; pin coders explicitly; validate content before processing.
5. Isolate renderers (no network, non-root, read-only, seccomp/AppArmor, limits); authenticate print queues.

## Lessons learned
* The vulnerable component is often three dependencies below the code you review.
* Extension and MIME checks are labels; content decides.
* A sandbox implemented inside the thing being sandboxed is a speed bump; layer kernel-enforced isolation under it.
* Version strings mislead when distributions backport; collect evidence of the fix.
* Test your own pipeline with harmless inputs before an attacker tests it with hostile ones.

*Sources: The Hacker News (22 Nov 2026), pwn.ai research (21 Nov 2026), Sophos advisory (23 Nov 2026).*
