============================================================
NAIRUD CAR RENTAL — SYSTEM CONTEXT DOCUMENT
IT12 (SIA) + IT14 (Service Management) — School Project
Last updated: 2026-11-30
============================================================

## SCOPE FRAMING (IMPORTANT)
This is a SCHOOL PROJECT. The system is designed as if it will be used consistently, but we are NOT chasing hyper-realism. We pick a reasonable, defensible rule, document the trade-off, and move on. Prefer the simpler option that costs less coding time. No payment handling in the system. No customer-facing portal.

Timeline: ~2 weeks to actually code.

## BUSINESS CONTEXT
- NAIRUD Car Rental: family-owned, registered 2025, Cabantian, Davao City.
- Owner: Hazel L. Pajela.
- 3 vehicles, automatic: TOYOTA Vios, TOYOTA Avanza, NISSAN Navara.
- No walk-ins; customers reach out via Messenger/call/text (repeat customers/referrals).
- Current process is entirely manual (Owner's memory and chat logs).

## IDENTIFIED PROBLEMS (Strict Order for Document)
1. Double-Booking & Inefficient Fleet Tracking (Memory-based).
2. No Audit Trail & Historical Data.
3. Inconsistent Rate Calculations & Quoting.
4. Fragmented Record Keeping & Data Loss (Revised from "Fragmented Communication" since there is no customer portal).

## SYSTEM OBJECTIVES (Must match Problem Order)
1. Centralize booking and scheduling.
2. Establish a digital audit trail.
3. Generate accurate historical reports.
4. Automate dynamic rate calculation.
5. Provide a module for centralized record keeping, late returns, and fee waivers.

## USER ROLES
- Admin (Redmond): System Administrator. Full access to system config, users, vehicles.
- Staff (Owner Hazel, Paula, Shanice): Operations. Bookings, vehicle status, returns, reports.

## SYSTEM RULES & LIFECYCLE
- Booking Statuses: Upcoming, Ongoing, Overdue, Finished, Cancelled, Needs Attention.
- Auto-start: Upcoming -> Ongoing automatically at start time. Manual start allowed.
- Car Unavailable at Start: If car is set to Unavailable at start time, booking does NOT auto-start. It gets flagged "Needs Attention" for staff to resolve (reassign car, cancel, or set car available).
- Grace Period: 2-hour gap required between adjacent bookings on the same car.
- Editing: Finished and Cancelled bookings are read-only. The Edit action is hidden, and direct edit or update requests are rejected.
- Car Status: Manual (Available/Unavailable + reason) + Automatic (Rented/Reserved derived from bookings).
- Car Change Prompt: Changing a booking's car forces a mandatory prompt to set the old car's manual status.
- Finish Return: Prompts to set car status (Available/Unavailable) and prompts if late fee is waived (stores extra_charge_computed AND waiver).
- Rates: Based on car, destination (Within Davao / Outside Davao / Custom), and duration brackets (<12h, 12-24h).
- Audit Trail: Every action logged.

## ARCHITECTURE & STACK
- Backend: PHP with Laravel Framework.
- Database: MySQL (Clever Cloud Free-Tier).
- Hosting: Render.
- IDE/Version Control: VS Code, Git/GitHub.

## FINAL ERD (5 Tables)
1. users (id, name, username, password, role)
2. cars (id, make, model, plate_number, transmission, seats, status, unavailable_reason, is_disabled)
3. car_rates (id, car_id, destination_type, duration_bracket, amount)
4. bookings (id, car_id, created_by, waived_by, customer_name, customer_contact, destination, destination_type, start_datetime, end_datetime, rental_type, driver_name, status, base_rate, custom_rate, extra_charge_computed, is_waived, actual_return_datetime)
5. audit_logs (id, user_id, action, target_table, target_id, details)

============================================================