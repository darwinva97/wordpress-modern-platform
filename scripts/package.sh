#!/usr/bin/env sh
set -eu

ROOT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
cd "$ROOT_DIR"

if [ ! -d release ]; then
  printf '%s\n' "release/ does not exist. Run make release first." >&2
  exit 1
fi

rm -f release.zip
(cd release && zip -qr ../release.zip .)
printf '%s\n' "Package generated: release.zip"

