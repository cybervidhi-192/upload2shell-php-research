/*  YARA -- PRODUCTION-CANDIDATE, NOT VALIDATED IN THIS LAB.
    Content-only rules (YARA does not see filenames here). Run them over files stored under an image/PDF
    extension, e.g.:  find /srv/uploads -type f \( -name '*.png' -o -name '*.jp*g' -o -name '*.pdf' \) -print0 | xargs -0 yara -r upload2shell.yar
    Heuristics: they flag *interpreter content in the wrong place*. They are not a patch and are
    bypassable; use them for triage/hunting only. */

rule PostScript_Or_EPS_Header
{
    meta:
        description = "PostScript / EPS document (a program, not a picture)"
    strings:
        $ps  = "%!PS"
    condition:
        uint32(0) == 0xC6D3D0C5 or uint16(0) == 0x2125 or $ps in (0..1024)
}

rule PostScript_Privileged_Operator_Tokens
{
    meta:
        description = "Interpreter-internal tokens that have no place in an uploaded document"
    strings:
        $t1 = ".forceput"
        $t2 = ".putgstringcopy"
        $t3 = "%pipe%"
        $t4 = "PermitFileWriting"
        $t5 = "LockFilePermissions"
        $t6 = ".currentpathcontrolstate"
        $ps = "%!PS"
    condition:
        $ps and 1 of ($t*)
}
