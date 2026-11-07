# 📱 hapifyMe Mobile App (React Native + Expo + TypeScript)

This is the official cross-platform mobile client for **hapifyMe**, designed for both **iOS** and **Android**. It connects seamlessly to the **hapifyMe REST API v1** (`/api/v1/`) with persistent JWT authentication, interactive polling, real-time messaging, and camera/gallery uploads.

---

## 🚀 Quick Start (Run on your Phone in 2 Minutes)

### 1. Install Dependencies
```bash
cd mobile
npm install
```

### 2. Start the Development Server
```bash
npm start
```

### 3. Open on your Phone
1. Download the free **Expo Go** app from the [App Store (iOS)](https://apps.apple.com/app/expo-go/id982107779) or [Google Play Store (Android)](https://play.google.com/store/apps/details?id=host.exp.exponent).
2. Open your phone's camera (iOS) or the Expo Go app (Android) and **scan the QR code** printed in your terminal.
3. The app will build JavaScript bundles in seconds and open directly on your device with instant live hot-reloading!

---

## 🏗️ Architecture & Project Structure

```
mobile/
├── assets/                  # App icons, splash screens, and adaptive assets
├── src/
│   ├── components/
│   │   └── PostCard.tsx     # Reusable post feed card (reactions, poll, comments, avatar)
│   ├── context/
│   │   └── AuthContext.tsx  # JWT authentication state, auto-login, SecureStore
│   ├── navigation/
│   │   └── RootNavigator.tsx # Bottom tab bar & modal navigation stacks
│   ├── screens/
│   │   ├── FeedScreen.tsx   # Pull-to-refresh & infinite-scroll main feed
│   │   ├── PostDetailScreen.tsx # Single post & comments thread
│   │   ├── CreatePostScreen.tsx # Post composer with image picker & poll builder
│   │   ├── MessagesScreen.tsx   # Direct message conversations with unread badges
│   │   ├── ProfileScreen.tsx    # User profile wall, stats chips, sign out
│   │   ├── LoginScreen.tsx      # Sign in with email or username
│   │   └── RegisterScreen.tsx   # Sign up form
│   ├── services/
│   │   └── api.ts           # Axios client configured with JWT interceptors
│   ├── theme/
│   │   └── colors.ts        # Dark slate theme matching hapifyMe web
│   └── types/
│       └── index.ts         # TypeScript definitions (User, Post, Comment, Poll)
├── app.json                 # Expo app configuration & permissions
├── package.json             # Mobile dependencies
└── tsconfig.json            # TypeScript configuration
```

---

## 🔌 API Configuration
By default, the app is pre-configured in `src/services/api.ts` to talk to the live production server:
```typescript
export const API_BASE_URL = 'https://apps.qualiadept.eu/hapifyme/api/v1';
```

If developing locally on your LAN, replace with your computer's local IP address (e.g., `http://192.168.1.100:8000/api/v1`).
