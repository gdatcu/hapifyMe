# hapifyMe API v1 — Usage & Testing Guide

This guide explains how to authenticate, work with, and test all **54 REST API v1 endpoints** powering the hapifyMe web and mobile applications.

---

## Key Files & URLs

| Resource | Location |
|---|---|
| **Production Base URL** | `https://apps.qualiadept.eu/hapifyme/api/v1` |
| **Local Dev Base URL** | `http://localhost:8000/api/v1` |
| **Interactive API Docs Portal (+ Swagger UI)** | `https://apps.qualiadept.eu/hapifyme/api/v1/docs/index.html` |
| **OpenAPI 3.0.3 Spec (Full Schemas & Examples)** | [`api/v1/docs/openapi.json`](../../api/v1/docs/openapi.json) |
| **Postman Collection (v2.1)** | [`hapifyMe-v1.postman_collection.json`](./hapifyMe-v1.postman_collection.json) |

---

## Authentication (JWT Bearer)

Most endpoints require a **JWT Bearer token** in the `Authorization` header:

```http
Authorization: Bearer <your_jwt_token>
Accept: application/json
Content-Type: application/json
```

### Public Endpoints (No Token Required)
- `GET /health` — API & database health check
- `POST /auth/register` — Create a new user account
- `POST /auth/login` — Authenticate and receive a JWT token
- `POST /auth/forgot-password` — Request a password reset token
- `POST /auth/reset-password` — Reset password using a reset token
- `GET /links/preview` — Fetch OpenGraph metadata for a URL

### Token Lifecycle
1. Call `POST /auth/login` (or `POST /auth/register`) to obtain a JWT `token`.
2. Pass `Authorization: Bearer <token>` on all protected requests.
3. Call `POST /auth/refresh` before expiration to get a fresh token without re-entering credentials.
4. Call `POST /auth/logout` to invalidate the current device session.

---

## Testing with Postman

### 1. Import the Collection
1. Open Postman → **Import**.
2. Select [`resources/api-doc/hapifyMe-v1.postman_collection.json`](./hapifyMe-v1.postman_collection.json).

### 2. Collection Variables
The collection comes pre-configured with variables you can edit under **Collection → Variables**:

| Variable | Default | Purpose |
|---|---|---|
| `baseUrl` | `https://apps.qualiadept.eu/hapifyme/api/v1` | Target API server (change to `http://localhost:8000/api/v1` for local testing) |
| `token` | *(empty)* | JWT token (auto-populated when you run Login/Register/Refresh) |
| `username` | `john_doe` | Target username for profile, friend, and message endpoints |
| `postId` | `1` | Target post ID for post, reaction, and comment endpoints |
| `commentId` | `1` | Target comment ID for `DELETE /comments/:id` |
| `messageId` | `1` | Target message ID for `DELETE /messages/:id` |
| `tag` | `hapifyme` | Hashtag for `GET /hashtags/:tag` |

> **Auto-Token Script**: `POST /auth/login`, `POST /auth/register`, and `POST /auth/refresh` include a Postman **Tests** script that automatically saves the returned JWT into `{{token}}`.

### 3. Recommended End-to-End Test Flow
Run requests in this order to test the full lifecycle cleanly:

1. **Sanity Check**: `GET /health`
2. **Authenticate**: `POST /auth/login` (saves `{{token}}` automatically) → `GET /auth/me`
3. **Posts & Engagement**:
   - `GET /posts` (home feed)
   - `POST /posts` (create a post; copy the returned `id` into `{{postId}}`)
   - `GET /posts/:id` → `PUT /posts/:id` → `POST /posts/:id/react` → `GET /posts/:id/reactions`
   - `POST /posts/:id/save` → `GET /posts/saved`
   - `POST /posts/:id/repost` → `POST /posts/:id/pin`
   - `POST /posts/views` → `GET /posts/:id/views`
4. **Comments**: `POST /posts/:id/comments` → `GET /posts/:id/comments` → `DELETE /comments/:id`
5. **Uploads** (`multipart/form-data`): `POST /upload/media` → `POST /users/profile/picture`
6. **Users & Friends**: `GET /users/:username` → `POST /friends/request/:username` → `GET /friends/requests` → `POST /friends/respond`
7. **Messages**: `GET /messages/conversations` → `POST /messages/:username` → `GET /messages/:username` → `POST /messages/:username/seen`
8. **Discovery**: `GET /search?q=...` → `GET /search/posts?q=...` → `GET /trends` → `GET /hashtags/:tag` → `GET /notifications`
9. **Cleanup / Logout**: `DELETE /posts/:id` → `POST /auth/logout`

---

## Testing in Swagger UI

1. Open `https://apps.qualiadept.eu/hapifyme/api/v1/docs/index.html`.
2. **Select the Server**: In the **Servers** dropdown at the top, select **`https://apps.qualiadept.eu/hapifyme/api/v1` (Production Server)**.  
   *(Avoid `/api/v1` when hosted under `/hapifyme/`, as relative root `/api/v1` resolves without the `/hapifyme` prefix.)*
3. **Log in**: Expand `POST /auth/login` → **Try it out** → **Execute**, then copy the `token` from the response.
4. **Authorize**: Click **Authorize** (top right), paste the JWT token, and confirm. Swagger UI persists your token across page reloads.
5. **Execute requests**: Expand any endpoint → **Try it out** → **Execute**.

---

## Automated CLI Testing (Newman & curl)

### Run with Newman
```bash
# Run against Production
npx newman run resources/api-doc/hapifyMe-v1.postman_collection.json

# Run against Local Dev Server
npx newman run resources/api-doc/hapifyMe-v1.postman_collection.json \
  --env-var "baseUrl=http://localhost:8000/api/v1"
```
*(Tip: Use a disposable test account/data before running destructive endpoints like `DELETE /posts/:id` or `POST /users/close-account` in a full collection run.)*

### Quick `curl` Examples
```bash
# 1. Login and extract token
TOKEN=$(curl -s -X POST "https://apps.qualiadept.eu/hapifyme/api/v1/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"log_email":"test_automat","log_password":"password123"}' \
  | jq -r '.token // .data.token')

# 2. Fetch current user profile
curl -s "https://apps.qualiadept.eu/hapifyme/api/v1/auth/me" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

---

## Endpoint Groups Overview (53 Endpoints)

| Folder | Count | Coverage |
|---|---|---|
| **Auth** | 8 | Login, register, current user (`/auth/me`), refresh, logout, password reset, health |
| **Posts** | 14 | Feed, CRUD, reactions, saves, reposts, pin, poll voting, view impressions & analytics |
| **Comments** | 3 | List, create (with `@mention` notifications), delete |
| **Uploads** | 2 | Image/media upload, user avatar upload |
| **Messages** | 6 | Conversations, chat history, send, typing indicator, mark seen, recall/delete |
| **Users** | 6 | Public profile, timeline posts, friends, mutual friends, update profile, close account |
| **Friends** | 5 | Requests list, send, cancel, accept/decline, remove friend |
| **Discovery** | 6 | Notifications, mark read, user search, post search, trending hashtags, hashtag feed |
| **Links** | 1 | OpenGraph URL preview metadata |
| **Devices** | 2 | Push notification token registration & unregistration (FCM / APNs) |
