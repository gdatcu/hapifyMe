#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MOBILE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
cd "$MOBILE_DIR"

BUILD_TYPE="release"
CLEAN_PREBUILD="true"
SKIP_PREBUILD="false"
# x86_64 = emulatoarele Android de pe PC / runner-ele CI (fără traducere ARM -> pornire rapidă)
ANDROID_ARCHS="${REACT_NATIVE_ARCHITECTURES:-arm64-v8a,armeabi-v7a,x86_64}"

for arg in "$@"; do
  case "$arg" in
    --debug) BUILD_TYPE="debug" ;;
    --release) BUILD_TYPE="release" ;;
    --no-clean) CLEAN_PREBUILD="false" ;;
    --skip-prebuild) SKIP_PREBUILD="true" ;;
    -h|--help)
      echo "Usage: ./scripts/build-apk.sh [--release|--debug] [--no-clean] [--skip-prebuild]"
      echo "Env:   REACT_NATIVE_ARCHITECTURES (default: arm64-v8a,armeabi-v7a,x86_64)"
      exit 0
      ;;
  esac
done

# Load local signing credentials automatically if present
if [[ -f "$MOBILE_DIR/credentials/keystore.env" && -z "${HAPIFYME_UPLOAD_STORE_FILE:-}" ]]; then
  # shellcheck disable=SC1091
  source "$MOBILE_DIR/credentials/keystore.env"
fi

if [[ -z "${ANDROID_HOME:-}" && -d "/opt/android-sdk" ]]; then
  export ANDROID_HOME="/opt/android-sdk"
fi

if [[ -z "${ANDROID_HOME:-}" || ! -d "${ANDROID_HOME}" ]]; then
  echo "Error: ANDROID_HOME is not set or does not exist." >&2
  exit 1
fi

export ANDROID_SDK_ROOT="$ANDROID_HOME"
export PATH="$ANDROID_HOME/platform-tools:$ANDROID_HOME/cmdline-tools/latest/bin:$PATH"

APP_VERSION="$(node -p "require('./app.json').expo.version")"
VERSION_CODE="$(node -p "require('./app.json').expo.android.versionCode || 1")"

echo "==> Building hapifyMe Android APK (v${APP_VERSION}, versionCode ${VERSION_CODE}, variant=${BUILD_TYPE}, archs=${ANDROID_ARCHS})"

if [[ ! -d "$MOBILE_DIR/node_modules" ]]; then
  echo "==> Installing npm dependencies..."
  npm ci
fi

echo "==> Running TypeScript check..."
npx tsc --noEmit

if [[ "$SKIP_PREBUILD" == "false" || ! -d "$MOBILE_DIR/android" ]]; then
  echo "==> Generating Android native project (expo prebuild)..."
  if [[ "$CLEAN_PREBUILD" == "true" ]]; then
    npx expo prebuild --platform android --clean --no-install
  else
    npx expo prebuild --platform android --no-install
  fi
fi

# Ensure sdk.dir is configured for Gradle
echo "sdk.dir=${ANDROID_HOME}" > "$MOBILE_DIR/android/local.properties"

if [[ "$BUILD_TYPE" == "release" ]]; then
  if [[ -n "${HAPIFYME_UPLOAD_STORE_FILE:-}" && -f "${HAPIFYME_UPLOAD_STORE_FILE}" ]]; then
    echo "==> Signing mode: RELEASE upload keystore (${HAPIFYME_UPLOAD_KEY_ALIAS:-unknown})"
    SIGNING_LABEL="release-signed"
  else
    echo "==> Signing mode: Debug fallback keystore (run 'npm run android:keygen' for production signing)"
    SIGNING_LABEL="debug-signed"
  fi
  GRADLE_TASK="assembleRelease"
  RAW_APK="$MOBILE_DIR/android/app/build/outputs/apk/release/app-release.apk"
else
  SIGNING_LABEL="debug"
  GRADLE_TASK="assembleDebug"
  RAW_APK="$MOBILE_DIR/android/app/build/outputs/apk/debug/app-debug.apk"
fi

echo "==> Running Gradle :app:${GRADLE_TASK}..."
(
  cd "$MOBILE_DIR/android"
  chmod +x ./gradlew
  ./gradlew "$GRADLE_TASK" \
    -PreactNativeArchitectures="${ANDROID_ARCHS}" \
    --init-script "$SCRIPT_DIR/gradle-maven-mirror.init.gradle" \
    --no-daemon \
    --stacktrace
)

if [[ ! -f "$RAW_APK" ]]; then
  echo "Error: Expected APK not found at $RAW_APK" >&2
  exit 1
fi

OUT_DIR="$MOBILE_DIR/releases"
mkdir -p "$OUT_DIR"

APK_FILENAME="hapifyMe-v${APP_VERSION}-build${VERSION_CODE}.apk"
OUT_APK="$OUT_DIR/$APK_FILENAME"
cp "$RAW_APK" "$OUT_APK"
cp "$RAW_APK" "$OUT_DIR/hapifyMe-latest.apk"

(
  cd "$OUT_DIR"
  sha256sum "$APK_FILENAME" > "SHA256SUMS.txt"
)

# Verify APK signature if apksigner is available
APKSIGNER="$(find "$ANDROID_HOME/build-tools" -name apksigner 2>/dev/null | sort -V | tail -n 1 || true)"
if [[ -n "$APKSIGNER" ]]; then
  echo "==> Verifying APK signature with $(basename "$(dirname "$APKSIGNER")")/apksigner..."
  "$APKSIGNER" verify --print-certs "$OUT_APK" | head -n 6
fi

APK_SIZE="$(du -h "$OUT_APK" | cut -f1)"
echo ""
echo "============================================================"
echo " APK Build Complete!"
echo " File:      $OUT_APK"
echo " Latest:    $OUT_DIR/hapifyMe-latest.apk"
echo " Size:      $APK_SIZE"
echo " Signing:   $SIGNING_LABEL"
echo " SHA-256:   $(cat "$OUT_DIR/SHA256SUMS.txt")"
echo "============================================================"
