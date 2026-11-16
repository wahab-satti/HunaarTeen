# HunarTeen

**Earn young, earn safe.** A React + PHP + MySQL micro-gig marketplace demo for teen freelancers, their guardians, and local clients.

This implementation follows the supplied SRS/SDS baseline: role-based portals, teen age checks, guardian review, multi-applicant gigs, client/freelancer chat and price offers, freelancer profiles and ratings, watermarked previews, internal escrow ledger, skill badge quiz, dispute resolution, and Safepay sandbox checkout. The 16 documented PHP modules are included, with additional API controllers and integration helpers.

## Important demo limits

- MySQL and the PHP API run on your laptop. Vercel hosts the React frontend only.
- For a public demo, keep the laptop running and expose the PHP API through a temporary or named HTTPS tunnel. Keep MySQL bound to localhost; do not expose port 3306.
- Safepay is sandbox-only here. The internal ledger records held/released/refunded states; JazzCash/EasyPaisa payouts are demo notifications only, and no real wallet transfer occurs.
- Guardian OTP is returned in the app only for the local demo (DEMO_OTP=true). No SMS is sent.
- New account registration requires a Gmail email verification code. Configure Gmail SMTP in `backend/.env` using a Google App Password; do not commit it.
- This is a semester project demo, not a production financial platform.

## Project layout

- frontend/ — React/Vite app for teen, guardian, client, and admin roles
- backend/ — PHP 8.2+ JSON API and domain modules
- backend/database/schema.sql — MySQL schema
- backend/bin/create-admin.php — create an admin account from the terminal
- docs/ — supplied project PDFs and setup guide
- docs/assignment4/ — final report, revised SRS/SDS, presentation, test matrix, bug log and demo notes
- PROGRESS_LOG.md — development milestones

## Start here

Follow docs/PC_SETUP.md for Windows installation/configuration, local run commands, Safepay key locations, and Vercel + laptop API setup.

Run the local model/validation checks from the repository root with `php tests/run_model_checks.php`; build the frontend from `frontend/` with `npm.cmd run build` on Windows.

## Main workflow

1. Register a client, a parent/guardian, and a teen account (teen age must be 15–19); each new account must verify its email code before sign-in.
2. Sign in as the teen and request a guardian link using the parent account email.
3. Use the demo OTP in the teen workspace to approve the link while signed in as the parent.
4. Sign in as a client, post a gig, then use Safepay sandbox to fund it.
5. Teen (15–19) or independent adult (20+) freelancers complete their profiles and apply to open gigs. Teen applications require an approved guardian link.
6. Clients compare expertise, experience, bios, portfolio links, and ratings, then chat with applicants and negotiate PKR offers. Both sides must agree on a price before the client selects one freelancer.
7. A parent reviews a selected teen gig and can read the client chat and price-offer history. After parent approval the client funds the agreed price; adult freelancers use independent accounts and wallet details.
8. The selected freelancer accepts, uploads a JPG/PNG preview, and the server watermarks it. The client approves the work or opens a dispute, then rates the freelancer.
9. The freelancer and, for teen work, their parent receive an in-app sandbox payout notice. It records a demo credit only; no real wallet money moves.

## Pakistan-focused features

- PKR budgets and local services such as design, tutoring, Urdu/English writing and translation, and help with CVs or online forms.
- Guardian review for teen work, with parents able to read client chats and price-offer history before work starts.
- JazzCash and EasyPaisa wallet details for parents and adult freelancers. Wallet ownership is self-reported; the sandbox currently only sends demo payout notices.

## API endpoints

- POST /api/auth/register, POST /api/auth/verify-email, POST /api/auth/resend-email-otp, POST /api/auth/login, GET /api/me
- GET/POST /api/guardian-links, POST /api/guardian-links/{id}/verify
- GET /api/guardian/gig-requests, POST /api/guardian/gig-requests/{id}/decision
- GET /api/guardian/application-reviews, GET /api/guardian/monitored-chats
- GET/POST /api/freelancer/profile, GET/POST /api/parent/wallet
- GET/POST /api/gigs, POST /api/gigs/{id}/fund|guardian-approval-request|accept|submission|approve|dispute
- POST /api/gigs/{id}/applications, GET /api/gigs/{id}/applications, POST /api/applications/{id}/messages, POST /api/offers/{id}/respond
- GET /api/gigs/{id}/preview, GET /api/payments/{tracker}
- POST /api/safepay/webhook, POST /api/admin/gigs/{id}/resolve
- POST /api/skills/quiz, GET /api/health

The PDFs in docs describe academic requirements. They are project references, not setup commands. This implementation adds your requested laptop-hosted database, Vercel frontend, and Safepay sandbox approach.
