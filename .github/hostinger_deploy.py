import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re
import shutil
import stat
import subprocess
import sys
import tempfile
import zipfile


ROOT_FILES = {"artisan", "index.php", "favicon.ico", "robots.txt", ".htaccess"}
SOURCE_DIRS = {"app", "bootstrap", "config", "database", "resources", "routes", "docs"}
PUBLIC_DIRS = {"admin", "build", "css", "frontend", "images", "js", "leasing_forms", "vendor"}
EXCLUDED_SUFFIXES = {".bak", ".gz", ".key", ".log", ".old", ".pem", ".sql", ".sqlite", ".tar", ".zip"}
DEPENDENCY_FILES = {"composer.json", "composer.lock"}


def deployable(name):
    path = PurePosixPath(name)
    parts = path.parts
    if not parts or path.is_absolute() or ".." in parts or str(path) != name:
        return False
    if len(parts) == 1:
        return name in ROOT_FILES
    if any(part.startswith((".", "_rem_")) for part in parts):
        return False
    if path.suffix.lower() in EXCLUDED_SUFFIXES or parts[:2] == ("bootstrap", "cache"):
        return False
    if parts[0] == "public":
        return len(parts) > 2 and parts[1] in PUBLIC_DIRS
    return parts[0] in SOURCE_DIRS


def git(*args):
    return subprocess.check_output(["git", *args])


def digest(data):
    if data is None:
        return None
    # Git's text normalization can differ from the existing Hostinger copy.
    if b"\x00" not in data:
        data = data.replace(b"\r\n", b"\n")
    return hashlib.sha256(data).hexdigest()


def revision(value):
    if not re.fullmatch(r"[0-9a-f]{40}", value):
        raise ValueError("Invalid deployment revision")
    return value


def build(before, after, output):
    before, after = revision(before), revision(after)
    subprocess.run(["git", "merge-base", "--is-ancestor", before, after], check=True)
    changed = git("diff", "--name-only", "-z", "--no-renames", before, after).decode().split("\x00")
    if DEPENDENCY_FILES.intersection(changed):
        raise ValueError("Composer dependency changes require a separate Hostinger dependency release")
    trees = [set(git("ls-tree", "-rz", "--name-only", sha).decode().split("\x00"))
             for sha in (before, after)]
    manifest = {"before": before, "after": after, "files": []}
    with zipfile.ZipFile(output, "w", zipfile.ZIP_DEFLATED) as archive:
        for name in filter(deployable, changed):
            before_data, after_data = [
                git("show", f"{sha}:{name}") if name in tree else None
                for sha, tree in zip((before, after), trees)
            ]
            manifest["files"].append([name, digest(before_data), digest(after_data)])
            if after_data is not None:
                archive.writestr(f"files/{name}", after_data)
        archive.writestr("manifest.json", json.dumps(manifest))


def target_for(root, name):
    target = root / name
    for path in [target, *target.parents]:
        if path == root:
            break
        if path.is_symlink():
            raise ValueError(f"Symlink in deployment path: {name}")
    if target.exists() and not target.is_file():
        raise ValueError(f"Deployment target is not a file: {name}")
    return target


def write_file(target, data, mode):
    if data is None:
        if target.exists():
            target.unlink()
        return
    target.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.NamedTemporaryFile(dir=target.parent, prefix=".deploy-", delete=False) as handle:
        temp = Path(handle.name)
        try:
            handle.write(data)
            handle.flush()
            os.fchmod(handle.fileno(), mode)
            temp.replace(target)
        finally:
            if temp.exists():
                temp.unlink()


def smoke(url):
    for endpoint in ("", "/login"):
        subprocess.run(
            ["curl", "--fail", "--silent", "--show-error", "--location",
             "--max-time", "15", "--output", "/dev/null", f"{url}{endpoint}"],
            check=True, stdout=sys.stderr,
        )


def receive(web_root, state, url):
    web_root = web_root.resolve(strict=True)
    command = os.environ.get("SSH_ORIGINAL_COMMAND")
    if command not in {"status", "check", "apply"}:
        raise ValueError("Unsupported deployment command")
    with (state.parent / "lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        current = revision(state.read_text().strip())
        if command == "status":
            print(current)
            return
        with tempfile.TemporaryFile(dir=state.parent) as payload:
            shutil.copyfileobj(sys.stdin.buffer, payload)
            with zipfile.ZipFile(payload) as archive:
                manifest = json.loads(archive.read("manifest.json"))
                after = revision(manifest["after"])
                if current != manifest["before"]:
                    raise ValueError("The deployed revision changed while this job was preparing")
                changes = []
                for name, expected, wanted in manifest["files"]:
                    if not deployable(name):
                        raise ValueError(f"Path is outside the deployment scope: {name}")
                    target = target_for(web_root, name)
                    exists = target.exists()
                    old = target.read_bytes() if exists else None
                    if digest(old) == wanted:
                        continue
                    if digest(old) != expected:
                        raise ValueError(f"Hostinger has a newer or different copy of {name}")
                    data = None if wanted is None else archive.read(f"files/{name}")
                    if digest(data) != wanted:
                        raise ValueError(f"Invalid deployment payload: {name}")
                    if data is not None and name.endswith(".php") and not name.endswith(".blade.php"):
                        subprocess.run(["php", "-l"], input=data, stdout=subprocess.DEVNULL, check=True)
                    mode = stat.S_IMODE(target.stat().st_mode) if exists else 0o644
                    changes.append((target, old, data, mode))
        if command == "check":
            print(f"Dry run passed. {len(changes)} file changes.")
            return
        # Write new assets first, then switch the manifest before removing old files.
        changes.sort(key=lambda change: (
            change[2] is None, change[0].name == "manifest.json", str(change[0])
        ))
        applied = []
        try:
            for target, old, data, mode in changes:
                write_file(target, data, mode)
                applied.append((target, old, mode))
            if changes:
                smoke(url)
            write_file(state, f"{after}\n".encode(), 0o600)
        except Exception:
            for target, old, mode in reversed(applied):
                write_file(target, old, mode)
            raise
        print(f"Deployed {after}. {len(changes)} file changes.")


parser = argparse.ArgumentParser()
actions = parser.add_subparsers(dest="action")
builder = actions.add_parser("build")
builder.add_argument("before")
builder.add_argument("after")
builder.add_argument("output", type=Path)
receiver = actions.add_parser("receive")
receiver.add_argument("root", type=Path)
receiver.add_argument("state", type=Path)
receiver.add_argument("url")
args = parser.parse_args()
if args.action == "build":
    build(args.before, args.after, args.output)
elif args.action == "receive":
    receive(args.root, args.state, args.url)
else:
    parser.error("Choose a deployment action")
