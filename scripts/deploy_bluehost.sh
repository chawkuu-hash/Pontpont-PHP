#!/usr/bin/env bash
set -euo pipefail

# Bluehost FTPS Deploy Script for Pont Pont Handbag Shop
# Usage:
#   FTP_PASS='...' ./scripts/deploy_bluehost.sh              # Deploy all core files
#   FTP_PASS='...' ./scripts/deploy_bluehost.sh index.php    # Deploy specific file(s)
#   ./scripts/deploy_bluehost.sh --dry-run                   # Preview files without uploading

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
cd "$PROJECT_ROOT"

DRY_RUN=0
FILES=()
for arg in "$@"; do
  if [[ "$arg" == "--dry-run" ]]; then
    DRY_RUN=1
  else
    FILES+=("$arg")
  fi
done

if [[ ${#FILES[@]} -eq 0 ]]; then
  FILES=(
    index.php promotions.php community.php admin.php profile.php install.php
    guide.php admin-guide.php editphoto.php
    PontPont_User_Guide.pdf PontPont_Admin_Guide.pdf
    privacy-policy.php data-deletion.php sitemap.php robots.txt .htaccess
    config api database assets
  )
fi

export DEPLOY_DRY_RUN="$DRY_RUN"
export DEPLOY_TARGETS="${FILES[*]}"

python3 - << 'PYEOF'
import ftplib
import getpass
import os
import sys
import urllib.request

dry_run = os.environ.get("DEPLOY_DRY_RUN") == "1"
targets = os.environ.get("DEPLOY_TARGETS", "").split()

upload_list = []
for target in targets:
    if not os.path.exists(target):
        print(f"⚠️  Skip missing: {target}")
        continue
    if os.path.isfile(target):
        upload_list.append(target)
    elif os.path.isdir(target):
        for root, dirs, files in os.walk(target):
            dirs[:] = [d for d in dirs if not d.startswith(".")]
            for fn in files:
                if fn.startswith(".DS_Store"):
                    continue
                rel = os.path.join(root, fn).replace("\\", "/")
                upload_list.append(rel)

upload_list = sorted(set(upload_list))
print(f"📦 Prepared {len(upload_list)} file(s) for FTPS deploy.")

if dry_run:
    for p in upload_list[:30]:
        print(f"  [dry-run] {p}")
    if len(upload_list) > 30:
        print(f"  ... and {len(upload_list) - 30} more")
    sys.exit(0)

host = os.environ.get("FTP_HOST", "50.6.52.211")
user = os.environ.get("FTP_USER", "admin@pontpontbagshop.com")
passwd = os.environ.get("FTP_PASS") or getpass.getpass(f"FTPS password for {user}@{host}: ")

ftps = ftplib.FTP_TLS()
ftps.connect(host, 21, timeout=30)
ftps.login(user, passwd)
ftps.prot_p()

ensured_dirs = set()
def ensure_remote_dir(remote_dir):
    if not remote_dir or remote_dir in ensured_dirs:
        return
    parts = remote_dir.split("/")
    cur = ""
    for part in parts:
        if not part:
            continue
        cur = f"{cur}/{part}" if cur else part
        if cur not in ensured_dirs:
            try:
                ftps.mkd(cur)
            except ftplib.error_perm:
                pass
            ensured_dirs.add(cur)

for rel in upload_list:
    remote_dir = os.path.dirname(rel)
    if remote_dir:
        ensure_remote_dir(remote_dir)
    with open(rel, "rb") as f:
        ftps.storbinary(f"STOR {rel}", f)
    print(f"  ✅ {rel}")

ftps.quit()
print("🚀 FTPS upload completed!")

try:
    req = urllib.request.Request("https://fgk.ije.mybluehost.me", method="HEAD")
    with urllib.request.urlopen(req, timeout=15) as resp:
        print(f"🔍 Live check: HTTP {resp.status}")
except Exception as e:
    print(f"⚠️  Live check skipped/failed: {e}")
PYEOF
