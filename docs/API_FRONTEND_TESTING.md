# Hotel Room Reservation System — API Guide for Frontend Testing

This document describes the authentication APIs available for frontend testing.

---

## 1. General Information

| Item | Value |
| --- | --- |
| API prefix | `/api` |
| Default (artisan serve) | `http://localhost:8000/api` |
| Laragon example | `http://hotel-room-reservation-system.test/api` |
| Auth type | Bearer token (Laravel Sanctum) |
| Request/Response format | JSON |
| Rate limit | 60 requests per minute per user/IP |

> Replace `{BASE_URL}` in the examples below with your actual API base URL.

Examples:

```text
# Local
http://127.0.0.1:8000

# Production
https://your-backend.onrender.com
```

### Required headers

For JSON requests:

```
Accept: application/json
Content-Type: application/json
```

For protected endpoints, also send the token returned by login:

```
Authorization: Bearer {token}
```

### CORS

The API allows requests from any origin (`config/cors.php`), so the frontend can call it directly from the dev server (default `http://localhost:5173`).

For production, restrict `allowed_origins` to the real frontend domain instead of allowing every origin.

### Password-reset email delivery

Password-reset emails are sent through the custom Mailgun HTTP API channel over HTTPS. The backend does not use the SMTP host/port for this flow.

Required backend environment variables:

```env
MAIL_FROM_ADDRESS=postmaster@your-mailgun-domain
MAIL_FROM_NAME="Hotel Reservation"
MAILGUN_DOMAIN=your-mailgun-domain
MAILGUN_SECRET=your-mailgun-api-key
MAILGUN_ENDPOINT=https://api.mailgun.net
```

Never commit `MAILGUN_SECRET` or any other real credential to GitHub.

---

## 2. Endpoint Summary

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| POST | `/api/login` | No | Log in and get a token |
| POST | `/api/logout` | Yes | Revoke the current token |
| GET | `/api/user` | Yes | Get the authenticated user |
| POST | `/api/forgot-password` | No | Send a password reset email |
| POST | `/api/reset-password` | No | Reset the password using a token |

---

## 3. Login

`POST {BASE_URL}/api/login`

### Request body

```json
{
  "email": "admingenz123@gmail.com",
  "password": "admin123"
}
```

### Validation rules

| Field | Rules |
| --- | --- |
| `email` | required, valid email, max 255 characters |
| `password` | required, string |

### Success — `200 OK`

```json
{
  "message": "Login successfull",
  "user": {
    "id": 1,
    "name": "Admin_Genz",
    "email": "admingenz123@gmail.com",
    "role": "admin"
  },
  "token": "1|abcdefghijklmnopqrstuvwxyz..."
}
```

> The frontend should store `token` (localStorage/sessionStorage) and send it as `Authorization: Bearer {token}` on protected requests.

### Error responses

**401 Unauthorized** — wrong email or password:

```json
{ "message": "Invalid email or password" }
```

**403 Forbidden** — account is deactivated:

```json
{ "message": "Your account is inactive. Please contact the administrator." }
```

**422 Unprocessable Entity** — validation failed:

```json
{
  "message": "The email field is required. (and 1 more error)",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

### Seeded test account

| Email | Password | Role |
| --- | --- | --- |
| `admingenz123@gmail.com` | `admin123` | admin |

> Created by `database/seeders/AdminSeeder.php`. Run `php artisan db:seed` if it does not exist.

---

## 4. Get Authenticated User

`GET {BASE_URL}/api/user`  *(requires Bearer token)*

### Success — `200 OK`

```json
{
  "id": 1,
  "name": "Admin_Genz",
  "email": "admingenz123@gmail.com",
  "role": "admin",
  "is_active": true,
  "email_verified_at": null,
  "created_at": "2026-01-01T00:00:00.000000Z",
  "updated_at": "2026-01-01T00:00:00.000000Z"
}
```

### Error — `401 Unauthorized`

Returned when the token is missing, invalid, or already revoked.

```json
{ "message": "Unauthenticated." }
```

---

## 5. Logout

`POST {BASE_URL}/api/logout`  *(requires Bearer token)*

No request body.

### Success — `200 OK`

```json
{ "message": "Logout successfull" }
```

> This revokes only the token used for the request. After logout, discard the stored token on the client.

### Error — `401 Unauthorized`

```json
{ "message": "Unauthenticated." }
```

---

## 6. Forgot Password

`POST {BASE_URL}/api/forgot-password`

Sends a password reset link to the user's email.

### Request body

```json
{ "email": "admingenz123@gmail.com" }
```

### Validation rules

| Field | Rules |
| --- | --- |
| `email` | required, valid email |

### Success — `200 OK`

```json
{
  "success": true,
  "message": "Password reset link sent to your email!"
}
```

### Error — `422 Unprocessable Entity`

Returned when the email is invalid or no user exists:

```json
{
  "success": false,
  "message": "We can't find a user with that email address."
}
```

### Reset link format

The email link points to the frontend:

```
{FRONTEND_URL}/reset-password?token={token}&email={email}
```

With the current config (`FRONTEND_URL=http://localhost:5173`):

```
http://localhost:5173/reset-password?token=abc123...&email=admingenz123@gmail.com
```

> The frontend `/reset-password` page should read `token` and `email` from the query string and submit them to `/api/reset-password` (see next section). Links expire after 60 minutes.

For production, the link uses the production `FRONTEND_URL`, for example:

```text
https://hotel-reservation-frontend-seven.vercel.app/reset-password?token={token}&email={email}
```

---

## 7. Reset Password

`POST {BASE_URL}/api/reset-password`

### Request body

```json
{
  "token": "abc123...",
  "email": "admingenz123@gmail.com",
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

### Validation rules

| Field | Rules |
| --- | --- |
| `token` | required |
| `email` | required, valid email |
| `password` | required, min 8 characters, must match `password_confirmation` |

### Success — `200 OK`

```json
{
  "success": true,
  "message": "Password reset successfully!"
}
```

> On success, all of the user's existing API tokens are revoked. The user must log in again.

### Error — `422 Unprocessable Entity`

Invalid or expired token:

```json
{
  "success": false,
  "message": "This password reset token is invalid."
}
```

Password does not meet requirements (Laravel validation error format):

```json
{
  "message": "The password field must be at least 8 characters. (and 1 more error)",
  "errors": {
    "password": ["The password field must be at least 8 characters."],
    "password_confirmation": ["The password confirmation does not match."]
  }
}
```

---

## 8. Suggested Frontend Test Flow

1. **Login** with the seeded account → store `token`.
2. **Get user** (`/api/user`) with the token → confirm identity/role.
3. **Logout** → then call `/api/user` again and confirm it returns `401`.
4. **Forgot password** with a valid email → check inbox for the reset link.
5. Open the reset link → confirm it loads the frontend with `token` and `email` in the query string.
6. **Reset password** → confirm success, then log in with the new password.
7. Test error cases: wrong password (401), deactivated account (403), missing reset fields (422), invalid/expired reset token (422), and invalid/revoked API access token (401).

---

## 9. Quick cURL Examples

```bash
# Login
curl -X POST {BASE_URL}/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"admingenz123@gmail.com","password":"admin123"}'

# Get user (replace {token})
curl {BASE_URL}/api/user \
  -H "Accept: application/json" \
  -H "Authorization: Bearer {token}"

# Logout
curl -X POST {BASE_URL}/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer {token}"

# Forgot password
curl -X POST {BASE_URL}/api/forgot-password \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"admingenz123@gmail.com"}'

# Reset password
curl -X POST {BASE_URL}/api/reset-password \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"token":"{token}","email":"admingenz123@gmail.com","password":"newpassword123","password_confirmation":"newpassword123"}'
```
