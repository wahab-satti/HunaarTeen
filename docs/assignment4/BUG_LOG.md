# HunarTeen Assignment 4 Bug Log

This log distinguishes code defects from local setup incidents. The original frontend/backend source was not tracked in the repository's two earlier documentation commits; the local history therefore cannot show separate historical commits for the setup incidents. No commit IDs or pull requests are fabricated.

| ID | Fault and impact | Cause | How found | Fix / status | Commit evidence |
|---|---|---|---|---|---|
| B1 | Vite failed dependency scan and could not render the app | Invalid JSX concatenation inside a component prop (`text="Local demo OTP: "+demo...`) | Vite parser output pointed to `frontend/src/App.jsx:53` | JSX prop corrected to a valid expression; production build now passes | Corrected state is included in the HunarTeen implementation snapshot; no earlier isolated commit exists |
| B2 | Frontend dev server could not load Rolldown native binding | npm optional platform binary was missing/invalid in `node_modules` | Rolldown error named `@rolldown/binding-win32-x64-msvc` and npm issue 4828 | Reinstalled dependencies with `npm.cmd install`; startup proceeded | Environment/dependency repair; no code commit exists |
| B3 | Composer could not install Safepay SDK | PHP CLI lacked curl, mbstring and zip support | Composer platform requirement diagnostics | Enabled the required PHP extensions and zip extraction support; Composer installed SDK | Machine setup, no repository commit |
| B4 | Browser could not reach `/api/health`; Cloudflare tunnel had no local service | PHP backend development server was not running | Local curl returned connection refused; server startup then health endpoint returned JSON success | Start `php -S 127.0.0.1:8000 -t public public/index.php` before opening tunnel | Operational startup correction, no source commit |
| B5 | Adult freelancer OTP registration would fail against the DB enum | `email_verifications.role` enum allowed teen/parent/client but omitted freelancer | Compared `AuthController::register()` allowed roles against fresh schema and upgrade migration; added regression assertions | Added freelancer enum value to fresh schema and upgrade migrations; local schema regression checks pass | Included in the source snapshot commit listed in the report; no distinct historical pre-fix commit |

The assignment requests each bug's fix commit. B1-B4 were reported and resolved during the user-guided setup before the original source was committed. B5 was found during this final review. Available Git history cannot support more detailed per-fault commit claims.
