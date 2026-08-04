#!/usr/bin/env sh
set -eu

ROOT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
cd "$ROOT_DIR"

if [ -f package-lock.json ]; then
  npm ci --ignore-scripts
else
  npm install --ignore-scripts
fi
npm run build

rm -rf release
mkdir -p release

rsync -aL --delete \
  --exclude '.git/' \
  --exclude '.github/' \
  --exclude '.husky/' \
  --exclude '.phpunit.cache/' \
  --exclude 'docker/' \
  --exclude 'docs/' \
  --exclude 'node_modules/' \
  --exclude 'release/' \
  --exclude 'release.zip' \
  --exclude 'tests/' \
  --exclude 'plugins/project-sync/tests/' \
  --exclude 'theme/project-theme/assets/src/' \
  --exclude 'theme/project-theme/node_modules/' \
  --exclude 'database/*.sql' \
  ./ release/

(cd release && COMPOSER_MIRROR_PATH_REPOS=1 composer install --no-dev --prefer-dist --optimize-autoloader --classmap-authoritative)

find release -name '.gitkeep' -delete
find release -name '*.map' -delete

printf '%s\n' "Release artifact generated in release/"
