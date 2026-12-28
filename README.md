<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

# Custom Laravel E-commerce (ShopBD)

A Laravel + Livewire e-commerce platform for Bangladesh, with cash-on-delivery checkout, landing pages, courier booking, finance management, fraud protection, AI tools, and browser + server-side ad tracking. with dynamic store settings, flash sales, coupons, shipping zones, product reviews, and full **browser + server-side Facebook Pixel / Conversions API tracking** (via a Cloudflare Worker) alongside Google Analytics 4.

---

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Environment Setup](#environment-setup)
- [Running the App](#running-the-app)
- [Facebook Pixel + Conversions API (Server-Side Tracking)](#facebook-pixel--conversions-api-server-side-tracking)
- [Google Analytics 4](#google-analytics-4)
- [TikTok Pixel + Events API](#tiktok-pixel--events-api)
- [Telegram Order Alerts](#telegram-order-alerts)
- [Queue and Scheduler](#queue-and-scheduler)
- [Courier Integration](#courier-integration)
- [Repeat Order Protection](#repeat-order-protection)
- [AI Features](#ai-features)
- [Deployment Checklist](#deployment-checklist)
- [License](#license)

---

## Features

**Storefront**
- Product variants, flash sales, coupons, shipping zones, reviews and order tracking
- Full checkout and quick checkout drawer
- Themes: Indigo, Blue, Orange, Green, Red, Likey, Ocean Glass, Ocean Caravan and Glass
- Generic landing pages (`/lp/{slug}`) and dedicated campaign pages

**Admin**
- Orders, incomplete orders, customers, staff roles and permissions
- Courier booking and status sync
- Telegram new order alerts with courier history and status buttons
- Finance: ledger, expenses, purchases, inventory, settlements, owners and investors
- Fraud lists, login attempts, activity log, analytics and team chat
- AI address correction and product content writing

---

## Requirements

- PHP 8.2+
- Composer
- Node.js 18+ & NPM
- MySQL / MariaDB
- A queue worker and a cron job on the server
- Optional: a Google Gemini API key for the AI features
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
- **The `Purchase` event is the most important one.** Each order stores a `fb_event_id`. The server event is not sent automatically at checkout: an admin confirms genuine orders from the order page, which keeps fake orders out of ad data.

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
3. Browse a product, add it to the cart, go to checkout and place a test order. Then open the order in admin and click **Meta: Not Sent** to send the server `Purchase` event.
4. Confirm in Events Manager that each event shows **"Browser" and "Server" both firing**, and that they're marked as **deduplicated** (this confirms the shared `event_id` is working correctly).

### Events fired

| Event | Trigger | Browser (Pixel) | Server (CAPI via Worker) | Shared event_id? |
|---|---|:---:|:---:|:---:|
| `PageView` | every page load | ✅ | — | no |
| `ViewContent` | product page visited | ✅ | ✅ | no (low priority) |
| `AddToCart` | item added to cart / Buy Now | ✅ | ✅ | no (low priority) |
| `InitiateCheckout` | checkout opened | ✅ | ✅ | yes |
| `Purchase` | server event sent when admin confirms | ✅ | ✅ | **yes (required)** |

`Purchase` is the only event where an exact match is required (it drives your ROAS reporting), which is why it's the only one built with a persisted `fb_event_id` stored on the `orders` table.

---

## Google Analytics 4

Set your GA4 Measurement ID and enable it from the same **SEO & Analytics** tab in admin settings. No Worker is needed for GA4 — it runs entirely client-side via `gtag.js`.

---
## TikTok Pixel + Events API

In **Settings → SEO & Analytics**, enter the TikTok Pixel ID and Events API access token, then enable it. Server events go through the same Cloudflare Worker. Clear the test event code after testing.

---

## Telegram Order Alerts

Each new order (customer or staff-created) is posted to a Telegram staff group with order details and courier history. Staff can move it to **Processing**, **Hold** or **Cancel** from the message.

### Requirements

- A queue worker (see [Queue and Scheduler](#queue-and-scheduler))
- A public HTTPS site with the correct `APP_URL` (needed for buttons)

### Setup

1. In Telegram, open **@BotFather**, send `/newbot` and copy the token.
2. Create a private staff group, add the bot, and send `/start@your_bot_username`.
3. In **Settings → Telegram**, paste the token and click **Test Connection**.
4. Click **Detect Chat ID**, then **Send Test Message**.
5. Turn on **Enable Telegram notifications** and click **Save All Settings**.
6. Click **Enable Buttons** to register the webhook (`https://yourdomain.com/webhooks/telegram`).

Each environment has its own database, so configure the live site separately from local.

Optional `.env` fallbacks, used only when the Settings fields are empty:

```env
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
```

### How it works

- The alert is queued with a 45-second delay.
- Courier history is checked before sending if the order has none saved.
- Buttons work only while the order has no courier booked and its status allows the action.
- Cancel asks for a preset or typed reason.
- The Telegram user's name is saved in the order status history. It does not count towards staff confirmation reports.
- Changes made in the admin panel appear on an old message only after someone taps one of its buttons.

### Test

This creates a real order record, so cancel it afterwards and do not book a courier.

```bash
php artisan telegram:test-order 01XXXXXXXXX --name="Test Customer"
```

### Security

- Anyone in the configured group can use the buttons and see customer details. Add staff only, and remove them when they leave.
- Never commit or share the bot token. If it leaks, send `/revoke` to @BotFather, save the new token and click **Enable Buttons** again.

### Troubleshooting

| Problem | Check |
|---|---|
| No alert | Notifications are enabled and saved, and the queue worker is running |
| `getUpdates` conflict on **Detect Chat ID** | Expected once buttons are enabled. Keep the saved chat ID |
| Buttons do nothing | `APP_URL` is correct, then click **Enable Buttons** again |
| Send errors | `storage/logs` and `php artisan queue:failed` |

A bot has only one webhook. Clicking **Enable Buttons** on a local or staging site with the same bot takes the buttons away from the live site, so use a separate bot for testing.

---

## Queue and Scheduler

Set a real queue driver in `.env` (not `sync`):

```env
QUEUE_CONNECTION=database
```

Run a worker, kept alive by Supervisor in production:

```bash
php artisan queue:work
```

Add the Laravel scheduler to cron:

```bash
* * * * * cd /path/to/lara_ecommerce && php artisan schedule:run >> /dev/null 2>&1
```

Run `php artisan list` to see the project's maintenance and sync commands.

---

## Courier Integration

Configure couriers in **Settings → Courier**.

| Courier | Needed | Webhook URL |
|---|---|---|
| Steadfast | API key, secret key, webhook token, pickup details | `https://yourdomain.com/webhooks/steadfast` |
| Carrybee | Client ID, secret, context, pickup stores, webhook secret | `https://yourdomain.com/webhooks/carrybee` |

Orders can also be delivered directly by your own team without a courier.

---

## Repeat Order Protection

Configure in **Settings → Order Protection**.

- Customers are matched by phone number or device.
- Block any new order, or only the same product.
- Set a normal block time and a longer one for blacklisted customers.
- Edit the popup message, call number and WhatsApp number.
- Whitelisted phones are never blocked. Admin-created orders are never blocked.

Device matching uses a cookie, so clearing browser data bypasses it. Phone matching still applies.

---

## AI Features

1. Create a key at `aistudio.google.com/apikey`.
2. Add it in **Settings → AI Address**. The default model is `gemini-3.5-flash-lite`, with `gemini-3.1-flash-lite` as backup.
3. Enable billing before sending real customer data. Free-tier content can be used to improve Google's products.

**Address correction:** each new order gets a suggested address, district and thana. Review it on the order page and click **Accept** or **Reject**. It needs the queue worker.

**Product content writer:** in the product form, paste rough notes and click **Optimize with AI**. Choose Bangla, mixed or English, review the copy, then pick FAQs and specifications. Click **Save** to keep them.

Always check AI output, especially health claims, before publishing.

---

## Deployment Checklist

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan queue:restart
```

Also run `php artisan storage:link` on the first deployment, and set `APP_ENV=production` and `APP_DEBUG=false`.

If you use Telegram alerts, configure **Settings → Telegram** on the live site. Run Artisan commands as the website user, not `root`, to avoid file permission problems.

---
## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
