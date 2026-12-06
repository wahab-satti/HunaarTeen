# Windows PC setup and deployment

This guide assumes Git, Node.js, PHP 8.6, Composer, MySQL Server, and MySQL Workbench are installed. Use PowerShell in VS Code. In PowerShell use npm.cmd if the npm script is blocked by execution policy.

## 1. Configure PHP extensions

Open the active php.ini and make sure these lines are uncommented:

    extension=curl
    extension=gd
    extension=mbstring
    extension=pdo_mysql
    extension=openssl

Open a new VS Code terminal and check:

    php -m | findstr /I "curl gd mbstring pdo_mysql"
    composer --version
    node -v
    npm.cmd -v

## 2. Create the local MySQL database

1. Start the MySQL80 service (or the service name selected by MySQL Installer).
2. Open MySQL Workbench and connect to your local server.
3. Open backend/database/schema.sql.
4. Execute the script with the lightning-bolt button. It creates the hunaarteen database and tables.
5. Keep MySQL listening locally on port 3306. Do not configure router port forwarding for MySQL.

## 3. Configure the PHP API

In a VS Code terminal:

    cd backend
    Copy-Item .env.example .env

Open backend/.env and set:

- APP_KEY: a fresh random string of at least 32 characters. Generate one in PowerShell with:
      [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
- DB_PASSWORD: the MySQL root password you chose in the installer.
- FRONTEND_ORIGINS: keep http://localhost:5173 for local work. Add the exact Vercel site origin later.
- Safepay keys (once you create your sandbox account): see “Where payment/API keys go” below.

Install PHP dependencies and start the API:

    composer install
    php -S 127.0.0.1:8000 -t public public/index.php

Leave this terminal open while using the app. The PHP API stays on your laptop.

## 3.1 Set up Gmail verification email

Registration sends a six-digit code through Gmail SMTP. Create or choose a Gmail account for this project. Google requires 2-Step Verification before you can create an App Password. Open your Google Account Security settings, enable 2-Step Verification, then visit the App Passwords page and create a password for HunarTeen. Google may hide this option on managed school/work accounts or accounts using Advanced Protection. See [Google's App Password help](https://support.google.com/accounts/answer/185833).

In `backend/.env`, fill these values. Use the Gmail address as both username and from address. Use the generated 16-character App Password, not your normal Gmail password:

    MAIL_HOST=smtp.gmail.com
    MAIL_PORT=587
    MAIL_USERNAME=your-gmail-address@gmail.com
    MAIL_PASSWORD=your-16-character-app-password
    MAIL_FROM_ADDRESS=your-gmail-address@gmail.com
    MAIL_FROM_NAME=HunarTeen

The project uses Gmail's authenticated STARTTLS SMTP connection on port 587. See [Google's SMTP settings](https://support.google.com/mail/answer/7104828). Keep this password private in `backend/.env`; do not put it in frontend files or commit it. After editing the file, stop and restart the PHP server. New registrations receive an email code that expires in 10 minutes; the app limits resends and incorrect attempts.

## 3.2 Upgrade an existing local database

If you already ran `schema.sql` earlier, run `backend/database/upgrade_email_and_parent_actions.sql` if you have not already done so, then run `backend/database/upgrade_marketplace_workflows.sql` once in MySQL Workbench. For each file, use **File → Open SQL Script**, click the lightning bolt, then right-click the `hunaarteen` schema and choose **Refresh All**. The marketplace update adds applications, chat, price offers, profile/rating, payout notification, and guardian review tables, adds the adult freelancer role to both account tables, adds wallet fields, and preserves existing users and gigs. Run the marketplace upgrade only once because it changes existing MySQL column definitions.

For a brand-new database, the updated `schema.sql` already creates the required tables and columns, so you do not need to run either upgrade script.

## 3.3 Marketplace workflow

1. Sign in as the parent and save the EasyPaisa/JazzCash provider, account holder name, and Pakistani mobile-wallet number in **Parent payout wallet**. The teen can then request the guardian link.
2. Sign in as a teen or 20+ adult freelancer and complete **Public freelancer profile** before applying. Adult freelancers enter their own wallet details here and do not need a parent account.
3. A client posts an open gig. Freelancers apply with a proposed PKR price. Client and freelancer can chat and exchange offers; the price must be accepted before the client selects that applicant.
4. For teen applicants, the parent reviews the selected gig and can read the chat and offers before approving. The client then funds the agreed amount through Safepay sandbox; the selected freelancer accepts and starts work.
5. After the client approves the submitted work, the parent and freelancer see an in-app payout notice. It is a demo ledger notice; the current sandbox does not transfer real funds to JazzCash or EasyPaisa.

## 4. Configure and run the React website locally

Open a second VS Code terminal:

    cd frontend
    Copy-Item .env.example .env.local
    npm.cmd install
    npm.cmd run dev

Open the local address Vite prints, normally http://localhost:5173.

## 5. Create the admin account

After the database and PHP dependencies are ready, open another terminal:

    cd backend
    php bin/create-admin.php

Enter a name, email, Pakistani phone number, and password. Then sign in through the website with that admin account. Public registration deliberately cannot create admins.

## 6. Where payment/API keys go

Create a separate Safepay sandbox account. In the Safepay dashboard, open Developers → API for the API key and secret, and Developers → Endpoints for the webhook signing secret.

Put these values only in backend/.env:

    SAFEPAY_ENV=sandbox
    SAFEPAY_API_KEY=your_sandbox_public_api_key
    SAFEPAY_SECRET_KEY=your_sandbox_secret_key
    SAFEPAY_WEBHOOK_SECRET=your_sandbox_webhook_signing_secret

The API key often starts with sec_. Keep secret and webhook keys private. Never put them in React files, frontend/.env.local, or Vercel environment variables. The .gitignore excludes backend/.env from Git.

Set the checkout return URLs for local use:

    SAFEPAY_SUCCESS_URL=http://localhost:5173/payment/return
    SAFEPAY_CANCEL_URL=http://localhost:5173/payment/return?cancelled=1

In the Safepay sandbox Developers → Endpoints, add this webhook URL once the backend has a public tunnel:

    https://YOUR-TUNNEL-HOST/api/safepay/webhook

Subscribe to payment success events. The server verifies Safepay’s X-SFPY-SIGNATURE before changing the escrow ledger. Safepay sandbox payments have no financial impact.

## 7. Let Vercel reach the API on your laptop

The database remains local. Vercel needs to call the PHP API, so your laptop must be on, online, and running PHP plus a secure tunnel.

For a temporary semester demo, install cloudflared from Cloudflare’s official download page. Start the PHP API first, then open another terminal and run:

    cloudflared tunnel --url http://127.0.0.1:8000

Copy the HTTPS trycloudflare.com address printed by the command. Quick Tunnels are temporary; their hostname changes each time and the terminal must remain open. Anyone with the URL can reach the exposed API, so share it only with people who need the demo. For a stable public address, configure a named Cloudflare Tunnel and domain. See https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/

In Safepay, use the tunnel URL for the webhook. In backend/.env, update:

- FRONTEND_ORIGINS to the exact Vercel origin, such as https://hunaarteen-demo.vercel.app
- SAFEPAY_SUCCESS_URL and SAFEPAY_CANCEL_URL to the Vercel website’s return page.

Restart the PHP API after changing its .env.

In Vercel, import the GitHub repository and set its Root Directory to frontend. Add this environment variable in the Vercel project settings:

    VITE_API_URL=https://YOUR-TUNNEL-HOST/api

Deploy or redeploy after setting it. The Vite frontend reads this public API base URL at build time. Do not put database or Safepay secrets in Vercel. See https://vercel.com/docs/frameworks/frontend/vite

When the tunnel stops, the deployed website can no longer reach your laptop API. The tunnel exposes only the PHP API; MySQL remains local and should not be exposed directly.

## Configuration quick reference

| Setting | Put it here | Purpose |
|---|---|---|
| MySQL host, database, username, password | backend/.env | PHP-to-local-MySQL connection |
| App signing key | backend/.env | Signs API login tokens |
| Safepay sandbox API/secret/webhook keys | backend/.env only | Server-side sandbox checkout and webhook verification |
| Allowed local/Vercel origins | backend/.env | Browser CORS allowlist |
| Local API URL | frontend/.env.local | Defaults to http://127.0.0.1:8000/api |
| Public API URL | Vercel variable VITE_API_URL | HTTPS tunnel URL plus /api |

## If something fails

- Composer says an extension is missing: enable curl and mbstring in the same php.ini as gd and pdo_mysql, then reopen the terminal.
- API returns a database error: check MySQL service status, Workbench connection, database import, and DB_PASSWORD.
- Browser shows a CORS error: add the browser’s exact website origin (scheme and host, no trailing slash) to FRONTEND_ORIGINS, then restart PHP.
- Safepay payment stays pending: confirm the sandbox webhook endpoint uses the active tunnel URL and payment-success events are enabled.
- After a Quick Tunnel restart: update Vercel’s VITE_API_URL, Safepay’s webhook URL, and backend origin/return settings that use the old hostname, then redeploy/restart.
