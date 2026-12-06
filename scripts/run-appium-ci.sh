#!/usr/bin/env bash
set -euo pipefail

APK_PATH="${APK_PATH:-$(pwd)/mobile/releases/hapifyMe-latest.apk}"
export APK_PATH

if [[ ! -f "$APK_PATH" ]]; then
  echo "Error: APK not found at $APK_PATH" >&2
  exit 1
fi

echo "==> Waiting for Android emulator package manager..."
adb wait-for-device
for i in $(seq 1 60); do
  if [[ "$(adb shell getprop sys.boot_completed 2>/dev/null | tr -d '\r')" == "1" ]]; then
    break
  fi
  sleep 2
done

# Disable animations for reliable, fast UI automation
adb shell settings put global window_animation_scale 0 || true
adb shell settings put global transition_animation_scale 0 || true
adb shell settings put global animator_duration_scale 0 || true

echo "==> Starting Appium server on port 4723..."
appium --port 4723 --allow-insecure uiautomator2:chromedriver_autodownload >/tmp/appium.log 2>&1 &
APPIUM_PID=$!

cleanup() {
  if kill -0 "$APPIUM_PID" 2>/dev/null; then
    echo "==> Stopping Appium server (PID $APPIUM_PID)..."
    kill "$APPIUM_PID" || true
    wait "$APPIUM_PID" 2>/dev/null || true
  fi
}
trap cleanup EXIT

echo "==> Polling http://127.0.0.1:4723/status ..."
READY="false"
for i in $(seq 1 30); do
  if curl -sf http://127.0.0.1:4723/status >/dev/null 2>&1; then
    READY="true"
    break
  fi
  sleep 1
done

if [[ "$READY" != "true" ]]; then
  echo "Error: Appium server failed to start within 30s." >&2
  cat /tmp/appium.log || true
  exit 1
fi

echo "==> Appium is ready. Running Layer 5 Native Android E2E suite..."
set +e
npm run test:appium
TEST_EXIT=$?
set -e

if [[ "$TEST_EXIT" -ne 0 ]]; then
  echo "==> Appium tests failed (exit $TEST_EXIT). Dumping last 120 lines of /tmp/appium.log:"
  tail -n 120 /tmp/appium.log || true
fi

exit "$TEST_EXIT"
