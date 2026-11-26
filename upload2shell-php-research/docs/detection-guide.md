# Detection guide

## Status labels (read first)

| Label | Meaning | Where |
|-------|---------|-------|
| **SIMULATED telemetry** | Hand-written events for offline rule development. Not captured from any system. | `poc/simulation/simulated_telemetry.jsonl` |
| **Lab telemetry** | JSON app log produced by this repo's containers when *you* run them. | `evidence/` after you run tests |
| **Production-candidate** | Rule written from the published research, syntax-checked only. **Not** validated against real telemetry or a SIEM. Tune before enabling. No rule in this repo is certified "production-ready". | `detection/**` |

## Rules and what they catch

| Hunting goal | Artifact | Notes |
|--------------|----------|-------|
| PS/EPS content uploaded with image extension | `sigma` rule 4, SPL #5, Elastic #5, `yara/` | Needs app logging of content type (the lab app does it) or file scanning of upload dirs |
| Unexpected Ghostscript execution | auditd `gs_exec`; Sigma rule 1; SPL #1/#2; Elastic #1 | Baseline first; many hosts run gs legitimately |
| ImageMagick -> Ghostscript relationship | Sigma rule 1 (ParentImage convert/magick); Sysmon `gs-and-imagemagick` | If gs is **linked as a library** (pwn.ai) there is no `gs` process: use upload-content and inventory controls instead |
| PHP-FPM/web spawning unexpected children | auditd `webuser_execve`; Elastic #2 | Filter `exe` for shells and interpreters |
| Shell from application directories / renderer | Sigma rule 2; SPL #3; Elastic #2; Sysmon `web-parent-spawns-shell` | Highest-fidelity rule here |
| Unexpected file creation by renderer accounts | Sigma rule 3; SPL #4; Elastic #4; Sysmon `renderer-file-creation` | Exclude framework caches |
| Abnormal thumbnail activity | SPL #8; Elastic #7 | Fixed thresholds are placeholders; baseline per host |
| Repeated processing failures | Sigma correlation rule 5; SPL #7; Elastic #6 | Failures can be probing or just bad files |
| Suspicious upload then renderer run | SPL #6; Elastic EQL sequence #3 | Same `request_id` (app log) or 30 s window (host events) |

## MITRE ATT&CK mapping

| Technique | ID | Relevance |
|-----------|----|-----------|
| Exploit Public-Facing Application | T1190 | Upload/preview/print endpoints feeding the renderer |
| Masquerade File Type | T1036.008 | PostScript delivered under .png/.jpg/.pdf names or MIME |
| Exploitation for Defense Evasion | T1211 | Bypassing the `-dSAFER` sandbox |
| Command and Scripting Interpreter: Unix Shell | T1059.004 | Shell started by the renderer process |
| Server Software Component: Web Shell | T1505.003 | Script files written to web directories (a *possible* follow-on; not reported as part of this CVE's demonstrations) |

## False-positive considerations
* PDF/EPS thumbnailing, CUPS filters (`gstopdf`), document-management workers legitimately run `gs`: treat rule 1 as baselining.
* Legitimate PDFs can contain `%!` sequences inside streams; the lab validator only inspects the first 4 KB for polyglot signals but a real
  PDF could still trip it. Expect rare false rejects; log and review rather than silently drop.
* CMS/framework code legitimately writes `.php` caches; exclude known cache paths.
* Failure bursts can come from large legitimate batch uploads.
* auditd on a container host sees host UIDs; remapped UIDs break `euid=33` filters.

## Limits
* Detections are not a fix. The only fix is a patched Ghostscript (>= 10.08.0 or a distro build that carries the fix).
* A renderer compromised in-process may emit no shell or file event at all; hence inventory and upload-content controls.
* Nothing here has been measured for detection rate or noise.
