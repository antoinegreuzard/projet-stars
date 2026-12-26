#!/bin/sh
# Compares the pages with their reference images, in the Docker image of Playwright: fonts look different on each system.
# To accept a new design: npm run test:visual -- --update-snapshots
set -e
cd "$(dirname "$0")/../.."

if [ -z "$BASE_URL" ]; then
    export BASE_URL=http://127.0.0.1:8102
    tests/browser/serve.sh 8102 true &
    trap 'pkill -P $! ; kill $!' EXIT
    curl --retry 60 --retry-delay 1 --retry-all-errors -fsS "$BASE_URL/up" -o /dev/null 2>&1
fi

version=$(node -p "require('@playwright/test/package.json').version")
docker run --rm --network host --ipc host --user "$(id -u):$(id -g)" \
    -e HOME=/tmp -e CI -e BASE_URL -v "$PWD:/app" -w /app \
    "mcr.microsoft.com/playwright:v$version-noble" \
    npx playwright test --project=visual "$@"
