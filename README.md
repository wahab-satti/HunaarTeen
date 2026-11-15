# HunarTeen ("Earn young, Earn safe")

A three-party micro-gig and escrow marketplace built for Pakistani teenage freelancers (ages 15–19), linked parents/guardians with mobile wallets (`JazzCash` / `EasyPaisa`), and local clients. Developed for **Software Construction (SEL-311)** at Bahria University, H-11 Campus, Islamabad.

## Course & Project Metadata
- **Course:** Software Construction (SEL-311) — Fall 2026 (BSE-5B)
- **Institution:** Bahria University, H-11 Campus, Islamabad
- **Instructor:** Engr. Saad Mazhar
- **Authors:** Raja Abdul Wahab Satti (`09-131242-098`), Zara Sumbal (`09-131242-100`)
- **Repository:** https://github.com/wahab-satti/HunaarTeen

## Core Domain & System Highlights
- **Age & Guardian Gatekeeping:** Enforces teen eligibility (`15–19` years) and requires OTP-verified guardian linkage (`03XX-XXXXXXX` mobile wallet) before accepting gigs.
- **Three-Party Escrow & Payouts:** Locks gig budgets in an internal escrow ledger (`held` -> `released` / `refunded`) and routes net payouts to the linked guardian's wallet upon client approval.
- **Watermarked Previews & Live Status:** Applies a diagonal `"HUNARTEEN PREVIEW - UNPAID"` watermark via PHP's `GD` library on preview uploads while the client UI polls status every 5 seconds via the `Fetch API`.
- **Polymorphic Gig & User Models:** Uses abstract base classes (`BaseUser`, `MicroGig`) and specialized subclasses (`TeenFreelancer`, `GuardianApprover`, `LocalClient`, `CreativeDesignGig`, `TechTutoringGig`) alongside a Singleton `DatabaseConnection`.

## Planned Architecture & Tech Stack
- **Frontend:** React (HTML5, CSS3, ES6+, `Fetch API` with 5s polling)
- **Backend:** Object-Oriented PHP (16 modules organized across `app/Core/`, `app/Models/`, and `app/Services/`)
- **Database:** MySQL with `PDO` prepared statements and 5 core tables (`users`, `guardian_links`, `gigs`, `submissions`, `transactions`)

## Repository Structure
- `README.md` — Project overview, architecture summary, and repository guide
- `PROGRESS_LOG.md` — Development milestones, issues encountered, and resolutions
- `docs/` — Software Requirements Specification (SRS), Software Design Specification (SDS), architecture/sequence/class/ERD diagrams, and prototype notes