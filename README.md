# Navix (RouteWise) — AI-Powered Logistics Route Optimization Platform

Plain PHP 8.2 + MySQL + vanilla JavaScript. No framework, no Composer, no npm, no build step.
A DHL / FedEx-style delivery system for Lahore built around four algorithms:
**Graph, Min-Heap, Dijkstra, A\***.

## 1. Setup (XAMPP / WAMP / Laragon)

1. Copy the `RouteWise` folder into `htdocs` (or any web root).
2. Create the database — in phpMyAdmin import, in this order:
   - `database/routewise.sql`  (creates `routewise_db` and all tables)
   - `database/seed_data.sql`  (demo users, 25 hubs, 47 roads, parcels)
   Or from a terminal:
   ```
   mysql -u root < database/routewise.sql
   mysql -u root routewise_db < database/seed_data.sql
   mysql -u root routewise_db < database/upgrade_features.sql   # v2 features (COD, OTP, SLA, RTO)
   ```
3. Check `app/config/database.php` (default: root / empty password / 127.0.0.1).
4. Open `http://localhost/RouteWise/` — or run `php -S 127.0.0.1:8099 -t .` and open `http://127.0.0.1:8099`.

Map tiles come from OpenStreetMap, so the maps need internet. Everything else is local.

## 2. Demo accounts (password for all: `password123`)

| Portal     | Email                     |
|------------|---------------------------|
| Admin      | admin@navix.test          |
| Dispatcher | dispatcher@navix.test     |
| Driver     | driver@navix.test (also driver2@, driver3@) |
| Customer   | customer@navix.test (also customer2@) |

## 3. The complete logistics flow (try it in this order)

1. **Customer → Book a Parcel**: pick pickup + delivery areas. Price and road distance come from Dijkstra.
2. **Dispatcher → Plan a Route**: select pending parcels, choose Dijkstra or A*, distance or traffic-aware time,
   pick a driver + van → *Optimise & preview* → *Create route* (dispatch immediately).
3. **Driver → Today's Route**: *Start route*, then *Drive* (simulation follows the exact algorithm path, or switch to
   *Phone GPS*). Location pings go to the server every 2 s. At each stop: *Delivered* / *Failed*.
4. **Customer → Live Tracking**: the van moves on the map, ETA and "stops before you" update every 4 s.
5. **Dispatcher / Admin → Live Fleet Map**: every van on the road.
6. **Algorithm Lab**: run Dijkstra vs A* between any two hubs and watch the Min-Heap pop order.
7. **Admin → Road Network**: set traffic or close a road; new "Fastest" routes avoid it.

## 4. Architecture (classic PHP layering)

```
page / api  ->  Controller  ->  Service  ->  DaoFactory  ->  DAO  ->  AppDB  ->  PDO / MySQL
                                   \-> app/algorithms (Graph, MinHeap, Dijkstra, AStar, RouteOptimizer)
```

- `app/core/`        Database (PDO), AppDB (query helpers + transaction), BaseDao, Auth, Request, Response
- `app/factories/`   DaoFactory — the only place DAOs are created
- `app/dao/`         one DAO per table, all SQL lives here
- `app/models/`      domain constants and rules (statuses, pricing)
- `app/services/`    business logic + transactions (Parcel, Dispatch, Driver, Tracking, Network, Account, Fleet, Analytics, Notification)
- `app/controllers/` input validation, then call services
- `app/algorithms/`  the four algorithms + multi-stop optimiser (nearest neighbour + 2-opt)
- `app/helpers/`     view helpers, CSRF, Validator, portal guards
- `api.php`          single JSON entry point (`api.php?route=resource/action`); routes in `app/config/api_routes.php`, logic in `app/controllers`
- `frontend/layouts/portal_layout.php` one shell for all four portals; `frontend/pages/<role>/`
- `assets/css/portal.css` portal design system; `assets/js/portal.js`, `maps.js`, `pages/*.js`

Security: password_hash/verify, session regeneration, httpOnly remember-me tokens, one CSRF token
(`X-CSRF-Token` header for APIs), prepared statements everywhere, customers can only see their own parcels.
