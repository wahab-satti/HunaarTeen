# Project progress

- Created a React/Vite frontend and PHP JSON API for the HunarTeen semester-project demo.
- Added MySQL schema, role-based accounts, guardian consent, gig and submission flow, watermarked previews, internal escrow ledger, disputes, skill quiz, admin setup, and Safepay sandbox integration.
- Added Windows setup and Vercel + laptop API configuration instructions in docs/PC_SETUP.md.
- The owner has run the app locally and completed a Safepay sandbox checkout. Localhost and temporary Cloudflare tunnel are required for remote API access; neither provides an uptime guarantee.
- Assignment 4 verification on 2026-12-16: `php tests/run_model_checks.php` passed 26/26 checks; `npm.cmd run build` passed; PHP lint passed across 149 backend PHP files (including bundled vendor files, with a non-blocking Safepay SDK PHP 8.6 deprecation notice).
- Fixed adult freelancer email verification by adding its role to the fresh schema and upgrade migration; regression checks cover both.
- Final report, revised SRS/SDS, 12-slide presentation, prototype comparison, test matrix, bug log and demo/viva notes are in `docs/assignment4/`.
- Gmail SMTP, live MySQL integration, live Safepay callback verification and public tunnel uptime were not run as part of this local automated verification.
