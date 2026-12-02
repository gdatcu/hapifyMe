#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
MOBILE_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
CRED_DIR="$MOBILE_DIR/credentials"
KEYSTORE_PATH="$CRED_DIR/hapifyme-release.keystore"
KEY_ALIAS="${HAPIFYME_UPLOAD_KEY_ALIAS:-hapifyme-upload}"

mkdir -p "$CRED_DIR"

if [[ -f "$KEYSTORE_PATH" ]]; then
  echo "Keystore already exists at: $KEYSTORE_PATH"
  echo "Delete or back it up first if you intentionally want to rotate keys."
  exit 1
fi

if ! command -v keytool >/dev/null 2>&1; then
  echo "Error: 'keytool' (from JDK) is required but not installed." >&2
  exit 1
fi

if [[ -z "${HAPIFYME_UPLOAD_STORE_PASSWORD:-}" ]]; then
  read -rsp "Enter keystore password (min 6 chars): " STORE_PASS
  echo
else
  STORE_PASS="$HAPIFYME_UPLOAD_STORE_PASSWORD"
fi

if [[ -z "${HAPIFYME_UPLOAD_KEY_PASSWORD:-}" ]]; then
  read -rsp "Enter key password (press Enter to reuse keystore password): " KEY_PASS
  echo
  KEY_PASS="${KEY_PASS:-$STORE_PASS}"
else
  KEY_PASS="$HAPIFYME_UPLOAD_KEY_PASSWORD"
fi

keytool -genkeypair -v \
  -storetype PKCS12 \
  -keystore "$KEYSTORE_PATH" \
  -alias "$KEY_ALIAS" \
  -keyalg RSA \
  -keysize 2048 \
  -validity 10000 \
  -storepass "$STORE_PASS" \
  -keypass "$KEY_PASS" \
  -dname "CN=hapifyMe, OU=Mobile, O=Qualiadept, L=Bucharest, ST=Bucharest, C=RO"

cat > "$CRED_DIR/keystore.env" <<EOF
export HAPIFYME_UPLOAD_STORE_FILE="$KEYSTORE_PATH"
export HAPIFYME_UPLOAD_STORE_PASSWORD="$STORE_PASS"
export HAPIFYME_UPLOAD_KEY_ALIAS="$KEY_ALIAS"
export HAPIFYME_UPLOAD_KEY_PASSWORD="$KEY_PASS"
EOF
chmod 600 "$CRED_DIR/keystore.env" "$KEYSTORE_PATH"

echo ""
echo "Release keystore created at: $KEYSTORE_PATH"
echo "Local env file saved at:     $CRED_DIR/keystore.env (gitignored — NEVER commit!)"
echo ""
echo "To enable production signing in GitHub Actions, add these 4 repository secrets:"
echo "  1. ANDROID_KEYSTORE_BASE64    -> output of: base64 -w 0 \"$KEYSTORE_PATH\""
echo "  2. ANDROID_KEYSTORE_PASSWORD  -> <your keystore password>"
echo "  3. ANDROID_KEY_ALIAS          -> $KEY_ALIAS"
echo "  4. ANDROID_KEY_PASSWORD       -> <your key password>"
echo ""
echo "Quick command to push secrets with GitHub CLI:"
echo "  base64 -w 0 \"$KEYSTORE_PATH\" | gh secret set ANDROID_KEYSTORE_BASE64"
echo "  gh secret set ANDROID_KEY_ALIAS --body \"$KEY_ALIAS\""
