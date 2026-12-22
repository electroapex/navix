# Navix v2 — new courier-operations features

Built on the existing Graph / Min-Heap / Dijkstra / A* platform. No new page
bloat: features are integrated into the existing portals (one new public page).

## Install / upgrade
- Fresh install: `database/routewise.sql` already includes the new columns.
- Existing database: run once →
  `mysql -u root routewise_db < database/upgrade_features.sql`
  (MariaDB/XAMPP friendly; safe to re-run.)

## The 12 features

1. **Cash on Delivery (COD)** — amount set at booking (customer & admin),
   snapshotted onto each delivery, collected at the doorstep.
2. **Delivery OTP** — server-generated 6-digit code shown on the customer's
   tracking page; the rider must enter it to confirm delivery (in-app, no SMS).
3. **Proof of Delivery** — recipient name captured; COD + OTP logged in the
   parcel timeline.
4. **SLA / promised time** — every parcel gets a promised-by deadline from its
   priority; parcels show On-time / Due soon / Overdue badges everywhere.
5. **Auto re-attempt** — a failed delivery is re-queued automatically until
   `max_attempts` (default 3) is reached.
6. **Return to Origin (RTO)** — after the last attempt fails, the parcel is
   marked `returned` and the customer notified.
7. **Driver COD reconciliation** — admin settles each rider's collected cash
   into a batch (Analytics → COD reconciliation).
8. **Public tracking** — `track.php` (no login) by tracking number; exposes
   only safe status + timeline (no phone, COD, OTP or exact address).
9. **Bulk parcel import (CSV)** — admin → Parcels → Import CSV.
10. **CSV exports** — parcels and COD settlements (filtered).
11. **Vehicle load / utilization** — route planner shows parcels, total weight,
    utilization vs the chosen vehicle's capacity, and COD to collect.
12. **On-time / SLA analytics** — on-time rate, overdue count, COD collected vs
    outstanding, returned count, and an at-risk list on the Analytics page.

## Where each lives
- Customer: Book a Parcel (COD field), Live Tracking (delivery code + COD + SLA).
- Driver: Today's Route (COD shown per stop; delivery needs OTP + COD confirm).
- Dispatcher: Plan a Route (load/utilization + COD metrics).
- Admin: Parcels (SLA + COD columns, Import/Export), Analytics (SLA + COD
  reconciliation + settlements, exports).
- Public: track.php.

## Theme
Refined "v2" layer appended to `assets/css/portal.css`: gradient icon chips,
layered elevation, heading accent bars, ambient background, richer sidebar and
tables. Blue / navy / cyan only — no indigo or violet.
