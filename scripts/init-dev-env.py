"""Create a local Compose environment with unique credentials, without overwriting an existing file."""
from pathlib import Path
import os
import secrets

root = Path(__file__).resolve().parents[1]
target = root / ".env"
# Use exclusive creation and restrictive permissions where the OS supports them.
try:
    fd = os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
except FileExistsError:
    print(".env already exists; leaving it unchanged.")
    raise SystemExit(0)
with os.fdopen(fd, "w", encoding="utf-8") as output:
    output.write("# Local development credentials; do not commit or share.\n")
    output.write(f"PG_DB_PASSWORD={secrets.token_hex(32)}\n")
    output.write(f"PG_DB_ROOT_PASSWORD={secrets.token_hex(32)}\n")
    output.write("PG_LOCAL_PORT=8000\n")
print("Created local .env. Run docker compose up --build -d --wait.")
