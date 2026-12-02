# hapifyMe Mobile App (React Native + Expo + TypeScript)

Official cross-platform mobile client for **hapifyMe** (Android & iOS), powered by the **hapifyMe REST API v1** (`https://apps.qualiadept.eu/hapifyme/api/v1`) with persistent JWT authentication (`expo-secure-store`), interactive polls, 6-reaction popovers, direct messaging, and camera/gallery uploads.

---

## Quick Start (Development)

```bash
cd mobile
npm ci
npm start
```

Scan the QR code in **Expo Go** (Android/iOS) or press `a` / `i` to open in an emulator.

---

## Building & Releasing the Android APK

The project is pre-configured with an automated, repeatable Android APK build and GitHub Releases pipeline using Expo Prebuild + Gradle (`plugins/withAndroidReleaseSigning.js`) and GitHub Actions (`.github/workflows/release-android-apk.yml`).

### Option 1: Automated GitHub Release (Recommended — Every Release)

#### Trigger via CLI (bumps version, tags, builds in CI, publishes GitHub Release)
```bash
cd mobile

# Patch release (e.g. 1.0.0 -> 1.0.1, auto-increments Android versionCode)
npm run release:apk -- patch

# Minor or major release
npm run release:apk -- minor
npm run release:apk -- major

# Explicit version
npm run release:apk -- 1.2.0
```
Pushing the `mobile-v*` tag automatically triggers **Actions → Release Android APK**, which:
1. Runs TypeScript verification (`npm run typecheck`)
2. Runs `expo prebuild --platform android` with `withAndroidReleaseSigning`
3. Compiles and signs `hapifyMe-v<version>-build<versionCode>.apk`
4. Generates `SHA256SUMS.txt` and attaches both to a new **GitHub Release** + workflow artifact

#### Trigger manually from GitHub UI (No terminal required)
1. Go to **GitHub → Actions → Release Android APK → Run workflow**.
2. Optionally specify `version`, `version_code`, `prerelease`, or `release_notes`.
3. Download the published `.apk` directly from **GitHub → Releases**.

---

### Option 2: Local Standalone APK Build & Optional Local Release

Requires **Node.js 22**, **JDK 21**, and **Android SDK** (`ANDROID_HOME` set).

```bash
cd mobile

# Build standalone release APK locally -> mobile/releases/hapifyMe-v<ver>-build<code>.apk
npm run build:apk

# Or build, tag, push, and publish GitHub Release directly from your machine (requires `gh` CLI)
npm run release:apk -- patch --local
```

Generated artifacts are saved under `mobile/releases/` (gitignored):
- `mobile/releases/hapifyMe-v<version>-build<versionCode>.apk`
- `mobile/releases/hapifyMe-latest.apk`
- `mobile/releases/SHA256SUMS.txt`

---

### Option 3: Production Release Signing Keystore (One-Time Setup)

Without a custom keystore, release APKs automatically fall back to the debug signing key so you can install and test immediately. For **production / Google Play / persistent upgrade signing** (so users can upgrade APKs in-place without uninstalling):

1. Generate your upload keystore once:
   ```bash
   cd mobile
   npm run android:keygen
   ```
   This saves `mobile/credentials/hapifyme-release.keystore` and `mobile/credentials/keystore.env` (both gitignored — **back them up securely in a password manager!**).

2. Add these **4 GitHub Repository Secrets** (**Settings → Secrets and variables → Actions**):
   - `ANDROID_KEYSTORE_BASE64` — `base64 -w 0 mobile/credentials/hapifyme-release.keystore`
   - `ANDROID_KEYSTORE_PASSWORD` — your keystore password
   - `ANDROID_KEY_ALIAS` — `hapifyme-upload`
   - `ANDROID_KEY_PASSWORD` — your key password

Once added, every subsequent CI and local build automatically signs with your production upload key.

---

### Option 4: Expo EAS Cloud Builds (Optional)

`mobile/eas.json` is pre-configured with APK and AAB profiles:
```bash
npx eas-cli build -p android --profile production      # Standalone APK
npx eas-cli build -p android --profile production-aab  # Google Play AAB
```

---

## Project Structure

```text
mobile/
├── assets/                          # App icon, adaptive icon, splash screen
├── plugins/
│   └── withAndroidReleaseSigning.js # Expo config plugin for env-driven APK signing
├── scripts/
│   ├── bump-version.js              # Syncs app.json + package.json version & versionCode
│   ├── generate-keystore.sh         # One-time production upload keystore generator
│   ├── build-apk.sh                 # Standalone APK build + apksigner verify + SHA-256
│   └── release-apk.sh               # Version bump + tag + CI/local GitHub Release
├── src/
│   ├── components/                  # PostCard, ImageLightboxModal
│   ├── context/                     # AuthContext (JWT + SecureStore)
│   ├── navigation/                  # RootNavigator (5-tab bar + modal stacks)
│   ├── screens/                     # Feed, Search, Messages, Notifications, Profile, Friends, Saved, Settings, Auth
│   ├── services/api.ts              # Axios client with Bearer JWT interceptor
│   ├── theme/colors.ts              # Dark slate palette matching hapifyMe web
│   └── types/index.ts               # Shared TypeScript models
├── app.json                         # Expo app configuration, permissions & versionCode
├── eas.json                         # EAS Build profiles (APK & AAB)
└── package.json                     # Dependencies and build/release scripts
```

## API Configuration

Configured in [`src/services/api.ts`](./src/services/api.ts):
```typescript
export const API_BASE_URL = 'https://apps.qualiadept.eu/hapifyme/api/v1';
```
