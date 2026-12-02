#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MOBILE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
REPO_ROOT="$(cd "$MOBILE_DIR/.." && pwd)"

BUMP_ARG="${1:-patch}"
MODE="${2:-ci}" # 'ci' pushes git tag to trigger GitHub Actions; '--local' builds locally and publishes via gh CLI

if [[ "$BUMP_ARG" == "-h" || "$BUMP_ARG" == "--help" ]]; then
  echo "Usage: ./scripts/release-apk.sh [patch|minor|major|current|X.Y.Z] [--local]"
  echo ""
  echo "Modes:"
  echo "  default   Bumps mobile version/versionCode, commits, creates tag mobile-vX.Y.Z, and pushes"
  echo "            to trigger the automated GitHub Actions APK Release workflow."
  echo "  --local   Also builds the APK locally and publishes a GitHub Release immediately via 'gh'."
  exit 0
fi

cd "$REPO_ROOT"

if [[ -n "$(git status --porcelain)" ]]; then
  echo "Error: Working tree has uncommitted changes. Commit or stash them before releasing." >&2
  exit 1
fi

echo "==> Bumping version (${BUMP_ARG})..."
BUMP_OUT="$(node "$MOBILE_DIR/scripts/bump-version.js" "$BUMP_ARG")"
NEW_VERSION="$(echo "$BUMP_OUT" | node -e "const d = JSON.parse(require('fs').readFileSync(0,'utf8')); console.log(d.version);")"
NEW_CODE="$(echo "$BUMP_OUT" | node -e "const d = JSON.parse(require('fs').readFileSync(0,'utf8')); console.log(d.versionCode);")"
TAG="mobile-v${NEW_VERSION}"

if git rev-parse "$TAG" >/dev/null 2>&1; then
  echo "Error: Git tag '$TAG' already exists. Choose a higher version." >&2
  exit 1
fi

if [[ -n "$(git status --porcelain mobile/app.json mobile/package.json)" ]]; then
  git add mobile/app.json mobile/package.json
  git commit -m "chore(mobile): bump Android release to v${NEW_VERSION} (build ${NEW_CODE})"
fi

git tag -a "$TAG" -m "hapifyMe Android APK v${NEW_VERSION} (build ${NEW_CODE})"

if [[ "$MODE" == "--local" ]]; then
  bash "$MOBILE_DIR/scripts/build-apk.sh" --release
  APK_FILE="$MOBILE_DIR/releases/hapifyMe-v${NEW_VERSION}-build${NEW_CODE}.apk"
  CHECKSUM_FILE="$MOBILE_DIR/releases/SHA256SUMS.txt"

  git push origin HEAD
  git push origin "$TAG"

  if command -v gh >/dev/null 2>&1; then
    gh release create "$TAG" "$APK_FILE" "$CHECKSUM_FILE" \
      --title "hapifyMe Android v${NEW_VERSION} (Build ${NEW_CODE})" \
      --generate-notes
    echo "==> Published GitHub Release $TAG!"
  else
    echo "==> Tag $TAG pushed. Install GitHub CLI (gh) or upload $APK_FILE to GitHub Releases."
  fi
else
  git push origin HEAD
  git push origin "$TAG"
  echo ""
  echo "==> Pushed tag $TAG!"
  echo "    GitHub Actions ('Release Android APK') will now build the APK and publish a GitHub Release automatically."
fi
