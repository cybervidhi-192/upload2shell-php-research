# Security and responsible use

* Use only on systems you own or are explicitly authorised in writing to test. The default lab binds to `127.0.0.1`.
* This repository contains no working exploit for CVE-2026-125396 and must not be extended with one. Do not add payloads,
  persistence, credential access or remote-execution tooling.
* Never expose the lab containers to a network. Never test third-party services.
* Do not run the researchers' published PoC outside a disposable, network-less environment (see `docs/testing-guide.md`).
* Report issues in this repo's code privately to the maintainers. Report Ghostscript issues to Artifex.
