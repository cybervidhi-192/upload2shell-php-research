# Evidence

Nothing in this directory is pre-populated with results. Files appear **only** when you run the commands in
`docs/testing-guide.md`. Rules:

* Every artifact keeps its original timestamp; never edit screenshots or logs.
* Name test output `pipeline-<service>-<UTC timestamp>.json` (the scripts already do).
* Record the exact `docker compose version`, image digest and `renderer_inventory.sh` output next to results.
* A result that was **simulated** (config A) must be labelled as simulated in any report. It demonstrates
  *where* Ghostscript would be reached, not that exploitation occurred.

`test-results/mime-matrix-authoring-sandbox.txt` is the one pre-existing file: real `file(1)` output
produced while authoring this repo (not in the lab containers). It is labelled as such.
