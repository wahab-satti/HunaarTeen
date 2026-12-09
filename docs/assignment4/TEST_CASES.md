# HunarTeen Assignment 4 Test Record

Execution date: 16 December 2026. The checks below ran locally against the PHP model/validation runner and frontend production build. Database-backed workflows, SMTP delivery, Safepay sandbox callbacks, and public tunnel access were not integration-tested in this environment.

| # | Input / action | Expected result | Actual result |
|---:|---|---|---|
| 1 | Email ` User@Example.com ` | Lowercase trimmed email | PASS: normalized |
| 2 | Malformed email | Validation error | PASS: `request_error` |
| 3 | Pakistani mobile `03001234567` | Accepted | PASS |
| 4 | Short phone `12345` | Validation error | PASS: `request_error` |
| 5 | Positive amount `2500` | PKR 2500 accepted | PASS |
| 6 | Zero budget | Rejected | PASS: `request_error` |
| 7 | EasyPaisa and valid mobile wallet fields | Normalized wallet fields | PASS |
| 8 | Unsupported wallet provider `Other` | Rejected | PASS: `request_error` |
| 9 | Fresh schema freelancer role in OTP table | Schema accepts adult freelancer | PASS: enum present |
| 10 | Existing DB migration freelancer role | Migration changes role enum | PASS: statement present |
| 11 | Birth date at age 15 | Eligible for teen role | PASS |
| 12 | Birth date at age 14 | Rejected for teen role | PASS |
| 13 | Birth date at age 19 | Eligible for teen role | PASS |
| 14 | Birth date at age 20 as teen | Rejected from teen role | PASS |
| 15 | Teen accepts a gig without parent approval | Acceptance blocked | PASS |
| 16 | Correct password against password hash | Authenticator returns true | PASS |
| 17 | Incorrect password against password hash | Authenticator returns false | PASS |
| 18 | Creative design gig PKR 1000 less 5% fee | PKR 950 payout | PASS |
| 19 | Design deliverable with watermark flag | Accepted | PASS |
| 20 | Design deliverable without watermark | Rejected | PASS |
| 21 | Tutoring gig PKR 1000 with 10 verified minutes | PKR 950 payout at 5% | PASS |
| 22 | Tutoring deliverable with verified minutes | Accepted | PASS |
| 23 | Tutoring gig with 0 verified minutes | Rejected | PASS |
| 24 | Correct answers to all five quiz items | Score 100 | PASS |
| 25 | Skill quiz score exactly 80% | Fails `above 80%` threshold | PASS |
| 26 | Wrong email/password login route | HTTP 401 invalid credentials | PASS by source inspection only; MySQL login integration not run |

**Execution summary:** 26 checks, 26 passed, 0 failed. Automated checks: `php tests/run_model_checks.php`. Frontend build: `npm.cmd run build` (Vite 8.4.2, success). PHP syntax scan: see report; all 149 PHP files under backend, including bundled vendor dependencies, linted successfully, with one non-blocking deprecation emitted from the third-party Safepay SDK on PHP 8.6.
