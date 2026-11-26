# Architecture, threat model and vulnerability research

**Evidence labels used throughout:** **[CONFIRMED]** = stated by a cited primary source; **[BACKGROUND]** = well-established
general knowledge that you should verify in the lab; **[HYPOTHESIS]** = plausible, not established here;
**[SIMULATED]** = produced by this repo's harmless simulator, never a real exploit.

Sources: (1) The Hacker News, 22 Nov 2026; (2) pwn.ai technical post "How We Hacked the Pipes", 21 Nov 2026;
(3) Sophos advisory sophos-sa-20261123-upload2shell, 23 Nov 2026. A fourth listed reference (cybersecuritynews.com) was
not retrieved while preparing this repo and is **not relied on**.

## 1. What is known about CVE-2026-125396

| Item | Statement | Label / source |
|------|-----------|----------------|
| Component | Ghostscript, before 10.08.0 | [CONFIRMED] (3) |
| Fix | 10.08.0, released 8 Sep 2026; distros ship it or backport | [CONFIRMED] (1)(2)(3) |
| Class | Use-after-free in the Type 1 font loader, leading to a write-what-where primitive | [CONFIRMED] (2) |
| Effect | A crafted PostScript/PDF defeats `-dSAFER`; commands run with the privileges of the renderer process | [CONFIRMED] (2)(3) |
| Score | CVSS 4.0 = 8.5 (High) from VulnCheck; CVE classifies attack vector as *local* | [CONFIRMED] (1)(3) |
| Remote reachability | Researchers reached it remotely through CUPS, Roundcube, WordPress plugins and others, because applications forward uploaded files to renderers | [CONFIRMED by researchers] (2); not reproduced here |
| In-the-wild use | "No reports" (1); "not aware of any public reports" (3) | [CONFIRMED as of 22-23 Nov 2026] |
| Public PoC | Sophos: PoC code publicly available. pwn.ai's published PoC demonstrates only an in-memory operator change, and fails on 10.08.0 | [CONFIRMED] (2)(3) |
| Workaround | Sophos lists "Workaround: No" yet suggests temporary mitigations (disable PS/EPS/PDF coders, isolate conversion), explicitly unvalidated; only updating fixes it | [CONFIRMED] (3) |

**Distribution status (as of 12 Nov 2026 per pwn.ai; re-check trackers):** Debian 12 vulnerable; Debian 13 fixed in
`10.05.1~dfsg-1+deb13u2`; Ubuntu fixed builds in USN-8949-1 (e.g. 24.04: `10.02.1~dfsg1-0ubuntu7.10`); Amazon Linux pending;
several SUSE lines in progress/affected; RHEL-family status **not established** by the researchers. [CONFIRMED] (1)(2).

## 2. Mechanism, at the level needed for defence

* **Ghostscript** is an interpreter for PostScript and PDF, with output devices (PNG, PDF, printer languages...). [BACKGROUND]
  PostScript is a Turing-complete language, so "rendering" a PostScript document **executes a program**. [CONFIRMED] (2)
* **`-dSAFER`** is intended to deny that program dangerous operations (arbitrary file access, running commands via
  `%pipe%`). It is enforced by checks **inside the interpreter**, not by the kernel (unlike seccomp). [CONFIRMED] (2)
* **The break.** Per (2): an internal font-loading helper holds a privileged store operation; a crafted Type 1 font made
  an operand check fail so the helper's privileged write could be driven by the document; that let the document create a
  reference that outlives the memory it points to (use-after-free), which gave read/write over interpreter memory, which
  was used to switch off the native path-control state and cached permission flags that `-dSAFER` relies on.
  The command was run as the renderer's own account (e.g. `www-data`, `lp`). This repo deliberately does **not**
  reproduce any of those steps.
* **Fix.** Upstream first validates operands before the failing step, then moves the helper into C and removes its
  dependence on the privileged store. [CONFIRMED] (2)
* **Takeaway.** `-dSAFER` is a defence-in-depth layer, not a security boundary against a hostile document.
  (3) states: "The -dSAFER option alone does not protect against this vulnerability."

## 3. How a PHP upload workflow reaches Ghostscript

```
browser --multipart--> nginx --FastCGI--> PHP-FPM (www-data)
   upload.php -> validate (ext? MIME? content?) -> store -> Imagick::readImage($path)
        -> ImageMagick picks a CODER from the file CONTENT (magic bytes), not from your validator's opinion
        -> PS/EPS/PDF coders use a DELEGATE  -> execs `gs`  -> Ghostscript interprets the document
```

* **[CONFIRMED] (2)** `PHP Imagick::readImage()` with ImageMagick 6.9.12-98 on PHP 8.3.6: ImageMagick selected PostScript
  from the content and delegated to Ghostscript; the proof used a `.pdf` filename on PostScript bytes. Roundcube: attachment
  declared `image/jpeg`, named `.jpg`, content PostScript; a thumbnail request triggered the chain.
* **[CONFIRMED] (2)** PHP **GD**, OpenCV, prebuilt Sharp, Jimp, Java ImageIO and Go decoders did **not** start Ghostscript
  for the tested inputs. Storing or copying a file does not render it; the later preview/convert step is what matters.
  Pillow, imageio, scikit-image, libvips (build dependent) and Qt KImageFormats (plugin dependent) can reach it.
* **[BACKGROUND]** ImageMagick keeps a policy file (`policy.xml`) and delegate table (`delegates.xml`); verify both with
  `magick -list policy` and `magick -list delegate` (see `poc/renderer_inventory.sh`).
* **Order of operations matters (2):** checking real file type *after* generating the thumbnail gives the renderer the first
  look at the file.

### Extension vs MIME vs content

| Signal | Who controls it | Used by the decoder? | This repo's treatment |
|--------|-----------------|----------------------|-----------------------|
| File extension | Attacker (filename) | Sometimes (fallback) | Allow-list, but never trusted alone |
| Declared MIME (`$_FILES['type']`) | Attacker (client header) | No | Logged only; only used by the *weak* validator |
| Real content (magic bytes) | The bytes themselves | **Yes** | Authoritative in `FileValidator::strict()`; mismatch = reject |

`tests/mime-tests/mime_matrix.sh` demonstrates this with libmagic on the fixtures.

### Direct vs indirect execution

| | Direct | Indirect (library) |
|-|--------|--------------------|
| Code | App calls `gs` via `exec()` | App calls Imagick/Pillow/libvips/Qt |
| Process view | `php-fpm -> gs` | `php-fpm -> convert/gs` **or** no new process at all if Ghostscript is linked as a library (2) |
| Code review finds it? | Grep for `exec`/`gs` | Not by grepping app code |
| Detection | Process-creation rules | Process rules **plus** upload-content and dependency inventory |

## 4. Threat model

* **Assets:** the web tier and the renderer's service account; files readable by that account; the host/container.
* **Attacker:** can send an uploaded file / email / print job. May be anonymous (public forms), or low-privileged (Author role).
* **Entry points:** upload, thumbnail/preview, import, conversion, print queue.
* **Trust boundaries:** client -> nginx; nginx -> PHP-FPM; PHP -> ImageMagick -> Ghostscript; renderer -> filesystem/network.
* **Impact (per researchers):** command execution as the renderer account. Beyond that, impact depends on that account's
  access and surrounding controls (an AppArmor profile stopped a shell in one test (1)). [HYPOTHESIS] for any specific
  deployment: lateral movement, data access.
* **Out of scope:** public/third-party systems, persistence, credential theft, weaponised payloads.

## 5. Lab architecture

```
host 127.0.0.1:8081 ─┐                       ┌─ app-vulnsim  (PIPELINE_MODE=vulnerable-sim, SIMULATED renderer)
                     ├─ web (nginx, uid 101)─┤        networks: backend (internal: true => no egress)
host 127.0.0.1:8082 ─┘     networks: edge+backend └─ app-secure   (PIPELINE_MODE=secure, hardened policy, proc_open off)
tools profile (offline, network_mode: none): inventory, gs-trace (permissive policy), gs-trace-hardened
monitor profile: tails JSON logs of both configurations
```

Controls: loopback publish; non-root users; `read_only` root fs; `cap_drop: ALL`; `no-new-privileges`; CPU/memory/PID
limits; uploads/thumbs/markers on `noexec,nosuid` tmpfs separate from code; backend network `internal: true`. Note the
`web` container is on a bridge network so Docker can publish the port; the **renderers** have no outbound route.
Base image is Debian 13 (trixie), where the fix is published; **do not downgrade** to bookworm.

### Config A: SIMULATED vulnerable architecture
Weak validation (extension + declared MIME). Content sniffing decides handling like a naive pipeline. Anything that sniffs as
PostScript/PDF is sent to `gs-sim.sh`, which logs `gs_entry_point_reached` and writes a marker file; it never reads or
interprets the document. **No vulnerable Ghostscript exists in this config.** It shows *where* the renderer would be reached.

### Config B: Secured architecture
Strict content validation (reject PS/EPS/polyglots, mismatches, double executable extensions, empty/unknown files, suspicious
interpreter tokens); store under a random `.dat` name outside the web root on a noexec mount; decode raster formats with an
**explicit coder prefix** (`png:`) under a policy that denies PS/EPS/PDF/XPS coders and script/network coders; PDFs stored but
not rendered in the web tier; PHP `disable_functions` and `open_basedir`.
For PDF previews you must keep, use a separate worker (no network, seccomp/AppArmor, tiny rootfs, timeouts) on patched
Ghostscript; see `remediation-guide.md`.

## 6. Open questions (do not assume)
1. Does your Imagick/ImageMagick build route PDF/PS to `gs` at all under your policy? -> run `gs-trace`/`gs-trace-hardened`.
2. Is the Ghostscript your app uses the one you patched (bundled copies, other images)? -> `renderer_inventory.sh` lists every `gs`/`libgs`.
3. RHEL-family fix status: not established by the researchers. [HYPOTHESIS]: check your vendor tracker.
