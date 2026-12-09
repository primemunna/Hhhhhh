# UPI Merchant APIs (PHP + Vercel)

A complete **UPI Merchant APIs** platform built in **PHP 8.3** for **Vercel** serverless deployment, featuring a **5-page User Panel**, an **8-page Admin Panel** (`GET /admin/auth`), **PhonePe by UPI** & **NPCI by UPI** merchant connection APIs, and **ZorvPay** auto wallet top-up integration.

## Pages & Routes

### Public & Auth
- `/` — Landing Page
- `/login` & `/register` — User Login / Signup
- `GET /admin/auth` — Admin Login Page (`pmirajmolla786@gmail.com` / `78723`)

### User Panel (5 Pages)
1. `/dashboard` — Total connected accounts, OTPs sent, active APIs, wallet balance
2. `/otps` — All OTP logs, phone numbers, provider, status
3. `/apis` — Buy first API or click **Add New API** (PhonePe by UPI / NPCI by UPI, Website URL, Name) -> shows API Key, OTP Send URL, Verify URL, Connect URL
4. `/wallet` — Wallet balance, **Add Money** via ZorvPay (`https://zorvpay.onrender.com`), auto-credit via webhook & return verification, transaction history
5. `/connected-accounts` — All accounts connected via the user's APIs

### Admin Panel (8 Pages)
1. `/admin` — Dashboard (all platform stats & revenue)
2. `/admin/users` — All users, Gmail addresses, User IDs, wallet balances
3. `/admin/wallet-requests` — All wallet add-money history & API buy history (with manual approve option)
4. `/admin/apis` — All purchased APIs across users
5. `/admin/connected-accounts` — All connected accounts across users
6. `/admin/otps` — All OTP logs
7. `/admin/api-prices` — Set PhonePe API Price & NPCI API Price
8. `/admin/settings` — Website name, logo URL, ZorvPay keys & settings

## Merchant REST API Endpoints
- `POST /api/v1/otp/send` — Header `X-API-Key: uma_live_...`, Body: `{"phone":"9876543210","upi_id":"user@ybl"}`
- `POST /api/v1/otp/verify` — Header `X-API-Key: uma_live_...`, Body: `{"session_id":"...","otp":"123456","bank_last4":"1234"}`
- `GET /api/v1/connect/status?api_key=uma_live_...` — Returns all connected accounts for that API key
- `POST /api/webhook/zorvpay` — ZorvPay webhook endpoint for automatic wallet credits

## Vercel Deployment
1. Push or upload this folder to GitHub / Vercel.
2. In Vercel **Project Settings → Environment Variables**, set:
   - `FIREBASE_DB_URL` (e.g. `https://your-project-default-rtdb.firebaseio.com`)
   - `FIREBASE_DB_SECRET` (Firebase database secret / legacy token)
   - `APP_SECRET` (random 32+ char string for cookie signing)
   - `ADMIN_EMAIL` (`pmirajmolla786@gmail.com`)
   - `ADMIN_PASSWORD` (`78723`)
   - `ZORVPAY_API_KEY` (`zp_live_4deac97fe91b98f464adb2a0cfaacfff3a8b653a`)
   - `ZORVPAY_WEBHOOK_SECRET` (`zp_whsec_30568570392ea90313bff98dda24d6bdc1f7`)
3. Set your ZorvPay dashboard webhook URL to `https://your-vercel-domain.vercel.app/api/webhook/zorvpay`.
