<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

# Custom Laravel E-commerce (ShopBD)

A Laravel + Livewire e-commerce platform with dynamic store settings, flash sales, coupons, shipping zones, product reviews, and full **browser + server-side Facebook Pixel / Conversions API tracking** (via a Cloudflare Worker) alongside Google Analytics 4.

---

## Table of Contents-

- [Requirements](#requirements)
- [Installation](#installation)
- [Environment Setup](#environment-setup)
- [Running the App](#running-the-app)
- [Facebook Pixel + Conversions API (Server-Side Tracking)](#facebook-pixel--conversions-api-server-side-tracking)
  - [How it works](#how-it-works)
  - [Step 1 — Get your Facebook Pixel ID & CAPI Token](#step-1--get-your-facebook-pixel-id--capi-token)
  - [Step 2 — Deploy the Cloudflare Worker](#step-2--deploy-the-cloudflare-worker)
  - [Step 3 — Configure the store admin settings](#step-3--configure-the-store-admin-settings)
  - [Step 4 — Test it](#step-4--test-it)
  - [Events fired](#events-fired)
- [Google Analytics 4](#google-analytics-4)
- [License](#license)

---

## Requirements

- PHP 8.2+
- Composer
- Node.js 18+ & NPM
- MySQL / MariaDB
- A [Cloudflare account](https://dash.cloudflare.com/sign-up) (free tier is enough) for server-side Facebook tracking

---

## Installation

```bash
git clone <your-repo-url> lara_ecommerce
cd lara_ecommerce

composer install
npm install

cp .env.example .env
php artisan key:generate
```

## Environment Setup

Edit `.env` with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lara_ecommerce
DB_USERNAME=root
DB_PASSWORD=
```

Then run migrations and seed (if seeders exist):

```bash
php artisan migrate
php artisan storage:link
```

## Running the App

```bash
php artisan serve
npm run dev
```

Visit `http://localhost:8000`. Admin panel lives under `/admin` (login with an account flagged `is_admin`).

---

## Facebook Pixel + Conversions API (Server-Side Tracking)

This project tracks e-commerce events **twice** — once from the browser (Facebook Pixel `fbq()`), and once from the server (Facebook Conversions API) — using the **same `event_id`** so Meta deduplicates them into a single, more reliable event. This protects your ad data from ad-blockers, iOS tracking restrictions, and lost browser events, while still keeping click-attribution data (`fbc`/`fbp` cookies) that only the browser can capture.

### How it works

```
Browser (fbq/Pixel) ──────────────┐
                                    ├──> same event_id ──> Meta dedupes ──> Events Manager
Laravel → Cloudflare Worker ───────┘
```

- **Laravel never talks to Facebook's API directly.** It sends event data to your Cloudflare Worker.
- **The Worker holds the real Facebook access token as a secret** — it never touches your database, your `.env`, or your admin panel. This keeps the token safe even if your Laravel app is ever compromised.
- **The `Purchase` event is the most important one** — it's generated with a `fb_event_id` UUID on the `orders` table at checkout time, then fired from both `order-success.blade.php` (browser) and `AnalyticsService::trackPurchase()` (server) using that same ID.

### Step 1 — Get your Facebook Pixel ID & CAPI Token

1. Go to [Meta Events Manager](https://business.facebook.com/events_manager2).
2. Select (or create) your Pixel — copy the **Pixel ID**.
3. Go to **Settings → Conversions API → Generate Access Token** — copy this token. You'll need it in Step 2 (never paste this into the Laravel admin panel — it goes into the Worker only).

### Step 2 — Deploy the Cloudflare Worker

1. Install Wrangler (Cloudflare's CLI), if you don't have it:

   ```bash
   npm install -g wrangler
   wrangler login
   ```

2. Create a new folder for the worker (outside your Laravel project) and add this file:

   **`worker.js`**
   ```js
   export default {
    async fetch(request, env) {
        const cors = {
        'Access-Control-Allow-Origin': env.ALLOWED_ORIGIN || '*',
        'Access-Control-Allow-Methods': 'POST, OPTIONS',
        'Access-Control-Allow-Headers': 'Content-Type',
        };

        if (request.method === 'OPTIONS') {
        return new Response(null, { headers: cors });
        }

        if (request.method !== 'POST') {
        return new Response('Method not allowed', { status: 405, headers: cors });
        }

        try {
        const body = await request.json();

        // Requests without "platform" are Facebook (backward compatible).
        if (body.platform === 'tiktok') {
            return await sendToTikTok(body, env, cors);
        }

        return await sendToFacebook(body, env, cors);
        } catch (err) {
        return json({ error: err.message }, 500, cors);
        }
    },
    };

    function json(data, status, cors) {
    return new Response(JSON.stringify(data), {
        status,
        headers: { ...cors, 'Content-Type': 'application/json' },
    });
    }

    async function sendToFacebook(body, env, cors) {
    const payload = {
        data: [
        {
            event_name: body.event_name,
            event_time: body.event_time || Math.floor(Date.now() / 1000),
            event_id: body.event_id,
            event_source_url: body.event_source_url,
            action_source: 'website',
            user_data: body.user_data,
            custom_data: body.custom_data || {},
        },
        ],
    };

    // Prefer a per-request test_event_code from Laravel (admin-toggleable)
    // over the static env var, so testing doesn't require redeploying the worker.
    if (body.test_event_code) {
        payload.test_event_code = body.test_event_code;
    } else if (env.TEST_EVENT_CODE) {
        payload.test_event_code = env.TEST_EVENT_CODE;
    }

    const fbRes = await fetch(
        `https://graph.facebook.com/v20.0/${body.pixel_id}/events?access_token=${env.FB_CAPI_TOKEN}`,
        {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        }
    );

    const fbData = await fbRes.json();
    return json(fbData, fbRes.status, cors);
    }

    async function sendToTikTok(body, env, cors) {
    // Fallback: no access token configured yet -> do nothing harmful.
    // Laravel marks the row failed with this message; "Resend" works once the secret is set.
    // Prefer the token sent by Laravel (admin settings); fall back to the worker secret.
    const accessToken = body.access_token || env.TIKTOK_ACCESS_TOKEN;

    if (!accessToken) {
        return json(
        { code: -1, message: 'TikTok access token is missing (not sent by the app and TIKTOK_ACCESS_TOKEN is not set on the worker); event not sent.' },
        400,
        cors
        );
    }

    const payload = {
        event_source: 'web',
        event_source_id: body.pixel_id,
        data: [body.event],
    };

    if (body.test_event_code) {
        payload.test_event_code = body.test_event_code;
    } else if (env.TIKTOK_TEST_EVENT_CODE) {
        payload.test_event_code = env.TIKTOK_TEST_EVENT_CODE;
    }

    const ttRes = await fetch('https://business-api.tiktok.com/open_api/v1.3/event/track/', {
        method: 'POST',
        headers: {
        'Content-Type': 'application/json',
        'Access-Token': accessToken,
        },
        body: JSON.stringify(payload),
    });

    const ttData = await ttRes.json();
    return json(ttData, ttRes.status, cors);
    }
   ```

3. Create a `wrangler.toml` next to it:

   ```toml
   name = "fb-capi-worker"
   main = "worker.js"
   compatibility_date = "2024-01-01"
   ```

4. Set your secrets (these are encrypted by Cloudflare and never appear in your code or dashboard again after creation):

   ```bash
   wrangler secret put FB_CAPI_TOKEN
   # paste the Conversions API token from Step 1 when prompted

   wrangler secret put ALLOWED_ORIGIN
   # e.g. https://yourdomain.com  (restricts which sites can call this Worker)

   wrangler secret put TEST_EVENT_CODE
   # optional — only needed while testing in Meta's "Test Events" tab
   ```

5. Deploy:

   ```bash
   wrangler deploy
   ```

   You'll get a URL like:
   ```
   https://fb-capi-worker.<your-subdomain>.workers.dev
   ```

   This is the URL you'll paste into the Laravel admin panel next.

### Step 3 — Configure the store admin settings

1. Log into `/admin` → **Settings** → **SEO & Analytics** tab.
2. Under **Facebook Pixel & Conversions API**:
   - **Pixel ID** — paste your Pixel ID from Step 1.
   - **Enable Pixel** — toggle on.
   - **Cloudflare Worker URL** — paste the `*.workers.dev` URL from Step 2.
3. Click **Save All Settings**.

> **Note:** The real Facebook access token is never entered here — it lives only in the Cloudflare Worker's secrets (Step 2.4). This keeps it safe even if your server is compromised.

### Step 4 — Test it

1. In [Meta Events Manager](https://business.facebook.com/events_manager2), open your Pixel → **Test Events** tab.
2. If you set `TEST_EVENT_CODE` as a Worker secret, events will show up here immediately when triggered.
3. Browse a product page (`ViewContent`), add to cart (`AddToCart`), go to checkout (`InitiateCheckout`), and place a test order (`Purchase`).
4. Confirm in Events Manager that each event shows **"Browser" and "Server" both firing**, and that they're marked as **deduplicated** (this confirms the shared `event_id` is working correctly).

### Events fired

| Event | Trigger | Browser (Pixel) | Server (CAPI via Worker) | Shared event_id? |
|---|---|:---:|:---:|:---:|
| `PageView` | every page load | ✅ | — | no |
| `ViewContent` | product page visited | ✅ | ✅ | no (low priority) |
| `AddToCart` | item added to cart / Buy Now | ✅ | ✅ | no (low priority) |
| `InitiateCheckout` | "Proceed to Checkout" clicked | ✅ | — | no |
| `Purchase` | order placed successfully | ✅ | ✅ | **yes — required** |

`Purchase` is the only event where an exact match is required (it drives your ROAS reporting), which is why it's the only one built with a persisted `fb_event_id` stored on the `orders` table.

---

## Google Analytics 4

Set your GA4 Measurement ID and enable it from the same **SEO & Analytics** tab in admin settings. No Worker is needed for GA4 — it runs entirely client-side via `gtag.js`.

---

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
