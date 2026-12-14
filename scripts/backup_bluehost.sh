#!/usr/bin/env bash
set -euo pipefail

# Bluehost FTPS Backup Script (Downloads assets/uploads and error_log)
# Usage:
#   FTP_PASS='...' ./scripts/backup_bluehost.sh

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
cd "$PROJECT_ROOT"

DATE_TAG="$(date +%Y-%m-%d_%H%M%S)"
export BACKUP_DIR="$PROJECT_ROOT/backups/$DATE_TAG"
mkdir -p "$BACKUP_DIR"

python3 - << 'PYEOF'
import ftplib
import getpass
import os

host = os.environ.get("FTP_HOST", "50.6.52.211")
user = os.environ.get("FTP_USER", "admin@pontpontbagshop.com")
passwd = os.environ.get("FTP_PASS") or getpass.getpass(f"FTPS password for {user}@{host}: ")
backup_dir = os.environ["BACKUP_DIR"]

ftps = ftplib.FTP_TLS()
ftps.connect(host, 21, timeout=30)
ftps.login(user, passwd)
ftps.prot_p()

downloaded = 0

def download_dir(remote_dir, local_dir):
    global downloaded
    os.makedirs(local_dir, exist_ok=True)
    try:
        items = ftps.nlst(remote_dir)
    except ftplib.error_perm:
        return
    for item in items:
        base = os.path.basename(item.rstrip("/"))
        if base in (".", "..", ""):
            continue
        remote_path = item if item.startswith(remote_dir) else f"{remote_dir}/{base}"
        local_path = os.path.join(local_dir, base)
        try:
            ftps.cwd(remote_path)
            ftps.cwd("/")
            download_dir(remote_path, local_path)
        except ftplib.error_perm:
            with open(local_path, "wb") as f:
                ftps.retrbinary(f"RETR {remote_path}", f.write)
            downloaded += 1

download_dir("assets/uploads", os.path.join(backup_dir, "uploads"))

try:
    with open(os.path.join(backup_dir, "error_log"), "wb") as f:
        ftps.retrbinary("RETR error_log", f.write)
    downloaded += 1
except ftplib.error_perm:
    pass

ftps.quit()
print(f"✅ Backup complete: {downloaded} file(s) saved to {backup_dir}")
PYEOF
