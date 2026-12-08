# HunarTeen: Design, Roles, Demo, and Viva Notes

## Architecture and objects

The React/Vite single-page client communicates with a PHP JSON API. Controllers validate authorization and coordinate domain services; models encapsulate role and gig rules; PDO repositories/SQL keep persistence in MySQL. The PHP front controller catches unhandled exceptions, logs details server-side, and returns a generic JSON error.

```mermaid
flowchart LR
  U[Teen / adult freelancer / client / parent] --> UI[React + Vite]
  UI -->|JSON, session token| API[PHP Router + Controllers]
  API --> S[Services: guardian, escrow, disputes, email OTP, watermark, Safepay]
  API --> M[Models: users and gig subtypes]
  S --> DB[(MySQL / PDO)]
  S --> MAIL[Gmail SMTP]
  S --> SP[Safepay sandbox]
  API --> FS[Local upload storage]
  UI -. five-second polling .-> API
```

## OOP concept map

| Concept | Class/file | Evidence |
|---|---|---|
| Encapsulation | `backend/app/Models/BaseUser.php`, `TeenFreelancer.php` | Protected user state and methods for password handling, age eligibility and acceptance rules |
| Inheritance | `TeenFreelancer`, `GuardianApprover`, `LocalClient` extend `BaseUser` | Shared account behavior with role-specific behavior |
| Inheritance | `CreativeDesignGig`, `TechTutoringGig` extend `MicroGig` | Specialized gig calculations and deliverable rules |
| Polymorphism | `backend/app/Models/MicroGig.php` and subclasses | Common payout/deliverable contract implemented with design/tutoring rules |
| Collections + iteration | `backend/app/Core/Router.php`, `backend/app/Services/SkillBadgeService.php` | Route/answer collections traversed with loops |
| Error handling | `backend/public/index.php`, `backend/app/Core/Api.php` | Catch/log unexpected exceptions and return clear JSON responses |
| Validation | `backend/app/Core/InputValidator.php` | Central email, phone, money, and wallet validation |

## Coupling, cohesion, and refactoring

Controllers are the coordination boundary, while email delivery, consent, payment ledger and watermark work are separate services. Each service has one job and receives its dependencies, reducing direct cross-layer coupling. SQL remains in controller methods in some flows, so persistence separation is not complete and is a suitable next refactor.

**Refactor completed:** wallet provider/number/account-name validation was duplicated between adult freelancer profile updates and parent wallet updates. The common rule now lives in `InputValidator::wallet(array $input): array`; both call sites use the same normalizer. This improves cohesion by keeping wallet rules in one validator and reduces the chance that the two account types accept different formats.

Before (duplicated controller logic, representative):

```php
$provider = $data['wallet_provider'] ?? '';
$number = InputValidator::phone($data['wallet_number'] ?? '');
if (!in_array($provider, ['JazzCash', 'EasyPaisa'], true)) {
    Api::fail('Choose JazzCash or EasyPaisa.', 422, 'request_error');
}
```

After:

```php
$wallet = InputValidator::wallet($data);
// $wallet contains validated provider, normalized number and account name.
```

## Requirements changes since baseline SRS/SDS v1.0

- Role model now includes adult freelancers (20+) alongside teen freelancers (15-19), clients and parents.
- New registration supports Gmail OTP; OTP delivery requires configured Gmail SMTP app password.
- Clients can receive applications, negotiate through messages/offers, compare freelancer profiles, and choose one applicant.
- Freelancer profiles include expertise, experience, bio, and client ratings/reviews.
- Parent dashboards include guardian approvals, teen activity/communication visibility, and wallet details.
- PKR local service categories include local writing/translation, forms/CV assistance, tutoring and creative work.
- Safepay remains sandbox checkout. A local ledger and notifications demonstrate escrow/release state; the demo does not perform actual EasyPaisa/JazzCash transfers.
- Runtime is local PHP/MySQL with optional temporary Cloudflare tunnel. Vercel may host frontend, but PHP API, database, uploads, and laptop uptime remain dependent on the owner's machine and network.

## Prototype conformance

The supplied two-page `docs/PROTOTYPE.pdf` is the high-fidelity reference; the team did not supply a Figma/Canva URL. The prototype depicts the landing/auth, teen, client, and parent/admin concepts in a green palette. The running UI screenshots supplied by the user show the evolved purple/navy dashboard with role-specific cards, parent approval status and client gig posting. These are user-provided localhost captures; their date/build was not independently verified. Differences reflect the later role workflow and visual refresh. The screenshots are included in `assets/` and in the final report.

## Five-minute demonstration (suggested)

1. (0:00-0:35) Explain the Pakistani youth gig-work problem, local PKR focus and safety gap.
2. (0:35-1:15) Sign in as client; create a micro-gig and explain budget, scope and sandbox-only payment.
3. (1:15-2:00) Switch to freelancer; show profile, application, proposal and client conversation/offer.
4. (2:00-2:45) Switch to teen; explain parent-linked approval and visible safety controls.
5. (2:45-3:35) Switch to parent; show guardian activity/approval and payment notification workflow.
6. (3:35-4:20) Show schema/ER diagram, class inheritance and the validation test runner.
7. (4:20-5:00) Show limitations: laptop-hosted API/DB must remain online; wallet payout is simulated, not a real transfer; invite questions.

## Presentation split (proposed)

The user asked us to divide the presentation. Proposed split: Raja presents problem, requirements, architecture/database and payment/backend flow. Zara presents role workflows, prototype-versus-running UI, testing/bug log and lessons learned. Both members should be able to answer questions about their contributions; this is a suggested plan, not a statement of historical Git authorship.

## Likely viva questions

- Why keep controllers, services and models in separate layers?
- Where does inheritance/polymorphism occur, and what happens when another gig type is added?
- How does a parent approval prevent a teen from accepting funded work?
- Why must a checkout return be confirmed server-side instead of trusting the browser redirect?
- What tables link an application, conversation, offer, guardian review and selected freelancer?
- What is the effect of laptop shutdown, changing IP, firewall rules or tunnel interruption?
- Which checks used a live database, Gmail SMTP or Safepay sandbox? (Answer accurately: those were not exercised by this local automated run.)
- Why is a simulated wallet payout different from a JazzCash/EasyPaisa payout integration?
