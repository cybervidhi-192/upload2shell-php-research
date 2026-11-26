# Upload2Shell – Ghostscript Security Research Lab

**Defensive Cybersecurity Research | CVE-2026-125396 | PHP | ImageMagick | Ghostscript | Docker**

A defensive security research project exploring the Upload2Shell vulnerability class and how insecure file-upload and thumbnail-processing pipelines can expose applications to command execution through Ghostscript.

This project demonstrates the security differences between a weakly validated upload pipeline and a hardened upload pipeline using PHP, ImageMagick, Imagick and Ghostscript.

> **Important:** This is a defensive research lab. The vulnerable configuration is a harmless simulator, not a real vulnerable Ghostscript installation. No working exploit or malicious payload is included.

---

## 1. Project Overview

Upload2Shell research focuses on how applications process uploaded files and how image or document-processing libraries can unintentionally pass attacker-controlled content to Ghostscript.

Applications such as WordPress, webmail platforms and print servers may process uploaded documents to generate previews, thumbnails or print output.

If the application does not properly validate uploaded content and uses a vulnerable rendering component, the processing pipeline may expose the server to security risks.

This project demonstrates:

- How file-upload pipelines process different file types.
- Why file extensions and declared MIME types cannot be trusted alone.
- How ImageMagick and Imagick interact with Ghostscript.
- How weak validation can allow suspicious content to reach a renderer.
- How strict content validation and security policies improve protection.
- How to identify and monitor suspicious renderer activity.

## 2. Research Objectives

The primary objectives of this project are:

1. Understand the Upload2Shell vulnerability and its potential impact.
2. Study the relationship between PHP, Imagick, ImageMagick and Ghostscript.
3. Build a local Docker-based research environment.
4. Compare weak and secure file-upload configurations.
5. Test MIME-type validation and file-content identification.
6. Examine Ghostscript execution paths.
7. Implement security policies and remediation controls.
8. Develop detection rules and security monitoring resources.

## 3. Technology Stack

| Technology | Purpose |
|---|---|
| PHP | Upload handling and application logic |
| Imagick | PHP image-processing extension |
| ImageMagick | Image and document processing |
| Ghostscript | PDF and PostScript interpreter |
| Docker | Isolated research environment |
| Docker Compose | Container orchestration |
| Nginx | Web server and reverse proxy |
| PowerShell | Windows command-line management |
| Bash | Test automation |
| Sigma | Detection rules |
| Splunk | Security monitoring rules |
| Elastic | Event detection |
| YARA | Pattern-based detection |

## 4. Lab Architecture

The lab contains two configurations for comparison.

### Configuration A – Vulnerable Simulator

- Uses weak file validation.
- Demonstrates how suspicious file content can reach a simulated renderer.
- Uses a harmless Ghostscript simulator.
- Records simulated renderer activity.
- Does not execute a real exploit.

**Local URL:**

`http://127.0.0.1:8081/`

### Configuration B – Secure Pipeline

- Implements strict content validation.
- Rejects suspicious PostScript and EPS content.
- Checks extension and actual file content.
- Applies a hardened ImageMagick security policy.
- Restricts dangerous processing operations.
- Stores uploaded files outside the web root.

**Local URL:**

`http://127.0.0.1:8082/`

### Architecture Diagram

```text
                 User Upload
                      |
                      v
                 Nginx Server
                      |
                      v
                   PHP-FPM
                      |
             File Validation
                      |
             +--------+--------+
             |                 |
             v                 v
       Configuration A   Configuration B
       Vulnerable-Sim         Secure
             |                 |
             v                 v
       Weak Validation    Strict Validation
             |                 |
             v                 v
       GS Simulator       Hardened Processing
             |                 |
             v                 v
       Simulated Logs     Rejected / Accepted
```

## 5. Project Structure

```text
upload2shell-php-research/
│
├── app/
│   ├── config/
│   ├── public/
│   └── src/
│
├── blog/
│   └── upload2shell-technical-blog.md
│
├── detection/
│   ├── auditd/
│   ├── elastic/
│   ├── sigma/
│   ├── splunk/
│   ├── sysmon/
│   └── yara/
│
├── docs/
│   ├── architecture.md
│   ├── setup-guide.md
│   ├── testing-guide.md
│   ├── detection-guide.md
│   └── remediation-guide.md
│
├── evidence/
│   ├── logs/
│   ├── screenshots/
│   └── test-results/
│
├── lab/
│   ├── Dockerfile
│   ├── nginx.conf
│   ├── php-secure.ini
│   ├── php-vulnsim.ini
│   ├── imagemagick-policy.xml
│   └── imagemagick-policy-permissive.xml
│
├── poc/
│   ├── simulation/
│   ├── safe_pipeline_test.php
│   ├── renderer_inventory.sh
│   └── trace_gs_invocation.sh
│
├── reports/
│   ├── executive-summary.md
│   └── vulnerability-assessment.md
│
├── tests/
│   ├── mime-tests/
│   ├── processing-tests/
│   ├── remediation-tests/
│   └── upload-tests/
│
├── docker-compose.yml
├── .env.example
├── .gitignore
├── README.md
├── SECURITY.md
└── LICENSE
```

## 6. Installation and Setup

### Prerequisites

- Windows 11 / Linux
- Docker Desktop
- Docker Compose V2
- Git
- PowerShell or Bash
- Web browser

### Step 1 – Clone the Repository

```bash
git clone https://github.com/YOUR_USERNAME/upload2shell-php-research.git
```

### Step 2 – Enter the Project Directory

```bash
cd upload2shell-php-research
```

### Step 3 – Configure Environment

For Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

For Linux:

```bash
cp .env.example .env
```

### Step 4 – Validate Docker Configuration

```bash
docker compose config -q
```

### Step 5 – Build Docker Images

```bash
docker compose build
```

### Step 6 – Start the Lab

```bash
docker compose up -d
```

### Step 7 – Verify Running Containers

```bash
docker compose ps
```

The lab should expose the two applications locally:

| Configuration | Address |
|---|---|
| Vulnerable Simulator | http://127.0.0.1:8081/ |
| Secure Configuration | http://127.0.0.1:8082/ |

## 7. Testing and Validation

The project includes automated tests for upload handling, content identification, processing behaviour and remediation.

### MIME-Type Testing

```bash
bash tests/mime-tests/mime_matrix.sh
```

Purpose:
- Identify actual file content types.
- Compare file extensions against actual content.
- Detect misleading file extensions.

### HTTP Upload Testing

```bash
bash tests/upload-tests/http_upload_tests.sh
```

Purpose:
- Upload harmless test fixtures to both configurations.
- Compare acceptance and rejection behaviour.
- Generate test result files.

### Processing Pipeline Testing

```bash
bash tests/processing-tests/run_pipeline_tests.sh
```

Purpose:
- Test both processing configurations.
- Compare weak and strict validation.
- Verify expected pipeline behaviour.

### Ghostscript Inventory

```bash
docker compose --profile tools run --rm inventory
```

Purpose:
- Identify Ghostscript installations.
- Inspect installed versions.
- Record the security verdict and its basis.

### Ghostscript Execution Trace

```bash
docker compose --profile tools run --rm gs-trace /srv/fixtures/valid.pdf
```

Hardened configuration:

```bash
docker compose --profile tools run --rm gs-trace-hardened /srv/fixtures/valid.pdf
```

These tests examine whether ImageMagick's processing path reaches Ghostscript under different policies.

### Remediation Testing

```bash
bash tests/remediation-tests/verify_hardening.sh
```

Purpose:
- Verify security configuration.
- Check hardening controls.
- Validate remediation settings.

**Note:** All test fixtures are harmless. The simulator does not execute a real Ghostscript exploit.

## 8. Research Findings and Observations

The documented lab walkthrough records the following results:

| Test | Configuration A | Configuration B |
|---|---|---|
| Pipeline test | 10/10 matched | 10/10 matched |
| PostScript disguised as PNG | Accepted by weak checks; simulated renderer reached | Rejected |
| Strict content validation | Weak validation | Enabled |
| Hardened ImageMagick policy | Permissive simulation policy | Restricted policy |

Additional observations:

- File extensions do not reliably identify actual file content.
- A file named `.png` may contain PostScript data.
- Image-processing libraries may invoke external rendering components.
- Content-based validation provides stronger protection than filename-only checks.
- Renderer isolation and patched dependencies are important security controls.

The results above are from the supplied lab walkthrough. They describe simulated pipeline behaviour, not successful exploitation of CVE-2026-125396.

## 9. Detection Engineering

This repository includes detection resources for security monitoring and threat detection research.

| Detection Resource | Purpose |
|---|---|
| Sigma | Suspicious process and execution patterns |
| Splunk | Security event monitoring |
| Elastic EQL | Event correlation |
| YARA | Pattern-based detection |
| auditd | Linux process and system auditing |
| Sysmon | System activity monitoring |

These rules are research resources and should be validated and tuned against the target environment before production deployment.

## 10. Security Recommendations

Recommended defensive measures:

1. Update Ghostscript to a vendor-supported fixed release.
2. Validate uploaded files using their actual content.
3. Reject suspicious PostScript and EPS content where unnecessary.
4. Restrict ImageMagick coders and delegates using security policies.
5. Avoid processing untrusted documents directly in the web application.
6. Run document-rendering services with minimum privileges.
7. Isolate rendering processes from sensitive files and networks.
8. Monitor unexpected Ghostscript and ImageMagick process activity.
9. Maintain logs of file uploads and processing operations.
10. Regularly review third-party libraries and dependencies.

## 11. Evidence and Documentation

The `evidence/` directory is intended for:

- Docker container status screenshots.
- Vulnerable simulator upload results.
- Secure configuration upload results.
- MIME-type test outputs.
- Pipeline test results.
- Ghostscript version verification.
- ImageMagick policy verification.
- Remediation test results.
- Structured monitoring logs.

Only verified execution evidence should be added to this directory.

## 12. Learning Outcomes

Through this research project, I explored:

- File-upload security.
- PHP application security.
- ImageMagick and Imagick processing.
- Ghostscript architecture and security.
- Docker-based security research.
- MIME-type and content validation.
- Security policy implementation.
- Vulnerability assessment and remediation.
- Detection engineering using Sigma, Splunk and Elastic.
- Security evidence collection and technical reporting.

## 13. Disclaimer

This repository is intended strictly for educational, defensive security research and authorised local testing.

- No real exploit is included.
- No vulnerable Ghostscript renderer is shipped.
- The vulnerable configuration uses a harmless simulator.
- All provided test fixtures are non-malicious.
- The default lab services bind to `127.0.0.1`.
- Do not expose the lab to public networks.
- Do not test systems without explicit authorisation.

Refer to [SECURITY.md](SECURITY.md) for additional safety information.

## 14. References

- [Ghostscript Official Website](https://www.ghostscript.com/)
- [ImageMagick Official Website](https://imagemagick.org/)
- [Docker Documentation](https://docs.docker.com/)
- [PHP Documentation](https://www.php.net/docs.php)
- [Sigma Rules](https://github.com/SigmaHQ/sigma)

---

**Project:** Upload2Shell – Ghostscript Security Research Lab  
**Category:** Cybersecurity Research | Application Security | Vulnerability Assessment | Detection Engineering  
**Environment:** Windows 11 | Docker Desktop | PHP | ImageMagick | Ghostscript

*Developed as a defensive cybersecurity research and learning project.*
