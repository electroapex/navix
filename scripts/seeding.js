/*
 * =====================================================================
 * NAVIX / ROUTEWISE  -  Database SEEDING  (database: routewise_db)
 * =====================================================================
 * Fills routewise_db with realistic SIMULATED data so every screen has
 * something to show. Generates ~250 parcels plus a fully connected set
 * of hubs, road edges, customers, drivers, dispatchers, vehicles,
 * routes, deliveries, stops, GPS pings, events, notifications and COD
 * settlements (well over a thousand rows in total).
 *
 * It does NOT create admin accounts - use admin.js (or the legacy
 * admin-create.js wrapper) for that.
 *
 * Run AFTER migration.js:
 *   cd scripts
 *   npm install
 *   node seeding.js
 *
 * All seeded logins use the password:  password123
 * Safe to re-run: reference data is only added when missing, and bulk
 * parcel generation is skipped once the table is already populated
 * (use FORCE=1 node seeding.js to add another batch anyway).
 * =====================================================================
 */

const mysql = require("mysql2/promise");
const bcrypt = require("bcryptjs");

const config = {
    host: process.env.DB_HOST || "127.0.0.1",
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || "root",
    password: process.env.DB_PASS || "",
    database: process.env.DB_NAME || "routewise_db",
};

const PARCEL_TARGET = Number(process.env.PARCELS || 250);
const PASSWORD_HASH = bcrypt.hashSync("password123", 10); // PHP-compatible

// ---- The Lahore road network (vertices + edges) ----------------------
const HUBS = [
    ["DEP", "Navix Central Depot", "Kot Lakhpat", 31.4697, 74.3390, 1],
    ["MAL", "Mall Road Hub", "Mall Road", 31.5580, 74.3350, 0],
    ["ANK", "Anarkali Point", "Anarkali", 31.5660, 74.3110, 0],
    ["DAT", "Data Darbar Junction", "Bhati Gate", 31.5790, 74.3050, 0],
    ["SHD", "Shahdara Gateway", "Shahdara", 31.6150, 74.2880, 0],
    ["BBG", "Badami Bagh Terminal", "Badami Bagh", 31.5900, 74.3250, 0],
    ["SHL", "Shalimar Gardens Hub", "Shalimar", 31.5850, 74.3820, 0],
    ["MGP", "Mughalpura Junction", "Mughalpura", 31.5700, 74.3700, 0],
    ["CNT", "Cantt Hub", "Lahore Cantt", 31.5200, 74.3800, 0],
    ["DHA", "DHA Phase 5 Hub", "DHA", 31.4650, 74.4050, 0],
    ["APT", "Airport Cargo Point", "Allama Iqbal Airport", 31.5210, 74.4030, 0],
    ["GUL", "Gulberg Hub", "Gulberg III", 31.5160, 74.3440, 0],
    ["MDT", "Model Town Hub", "Model Town", 31.4830, 74.3260, 0],
    ["GDT", "Garden Town Point", "Garden Town", 31.5020, 74.3200, 0],
    ["JHT", "Johar Town Hub", "Johar Town", 31.4690, 74.2720, 0],
    ["TWN", "Township Point", "Township", 31.4500, 74.3050, 0],
    ["FST", "Faisal Town Point", "Faisal Town", 31.4800, 74.3000, 0],
    ["IQT", "Iqbal Town Hub", "Allama Iqbal Town", 31.5140, 74.2850, 0],
    ["SMN", "Samanabad Point", "Samanabad", 31.5360, 74.3000, 0],
    ["TNB", "Thokar Niaz Baig", "Thokar", 31.4720, 74.2380, 0],
    ["BHR", "Bahria Town Hub", "Bahria Town", 31.3700, 74.1850, 0],
    ["RWR", "Raiwind Road Point", "Raiwind Road", 31.4300, 74.2600, 0],
    ["VAL", "Valencia Point", "Valencia Town", 31.4050, 74.2550, 0],
    ["KLM", "Kalma Chowk", "Ferozepur Road", 31.5040, 74.3310, 0],
    ["WLT", "Walton Point", "Walton", 31.4900, 74.3600, 0],
];

const EDGES = [
    ["DEP","MDT","low"],["DEP","TWN","medium"],["DEP","WLT","medium"],["DEP","DHA","low"],
    ["MDT","GDT","medium"],["MDT","FST","low"],["MDT","KLM","high"],["MDT","WLT","medium"],
    ["GDT","KLM","high"],["GDT","IQT","medium"],["GDT","FST","low"],
    ["KLM","GUL","high"],["KLM","MAL","high"],["KLM","SMN","medium"],
    ["GUL","MAL","high"],["GUL","CNT","medium"],["GUL","WLT","medium"],
    ["CNT","APT","low"],["CNT","MGP","medium"],["CNT","DHA","low"],["CNT","WLT","low"],
    ["DHA","APT","low"],["APT","SHL","medium"],
    ["MGP","SHL","medium"],["MGP","MAL","high"],["MGP","BBG","high"],
    ["MAL","ANK","high"],["MAL","BBG","medium"],["ANK","DAT","high"],["ANK","SMN","medium"],
    ["DAT","SHD","medium"],["DAT","BBG","high"],["BBG","SHD","medium"],
    ["SMN","IQT","medium"],["SMN","DAT","medium"],
    ["IQT","JHT","medium"],["IQT","FST","low"],
    ["JHT","FST","low"],["JHT","TNB","medium"],["JHT","RWR","low"],["JHT","TWN","medium"],
    ["TWN","FST","low"],["TWN","RWR","medium"],
    ["TNB","BHR","low"],["TNB","RWR","medium"],["RWR","VAL","low"],["VAL","BHR","low"],
];
const SPEED = { low: 45, medium: 32, high: 20 };

// ---- Name / value pools ----------------------------------------------
const FIRST = ["Ahmed","Bilal","Hamza","Usman","Imran","Zeeshan","Ali","Sara","Ayesha","Fatima","Hina","Nadia","Omar","Kashif","Rizwan","Tariq","Saima","Noman","Faizan","Adeel","Maryam","Zainab","Hassan","Bushra","Danish","Shahid","Iqra","Komal","Waseem","Yasir","Rabia","Sana","Junaid","Asad","Mehak","Areeba"];
const LAST = ["Malik","Ahmed","Raza","Khan","Butt","Sheikh","Iqbal","Hussain","Javed","Nawaz","Farooq","Rehman","Saeed","Chaudhry","Gondal","Bhatti","Qureshi","Siddiqui","Shah","Mughal","Dar","Awan"];
const PACKAGES = ["document","small_box","medium_box","large_box","fragile"];
const BASE_PRICE = { document: 180, small_box: 250, medium_box: 420, large_box: 750, fragile: 520 };
const PRIORITIES = ["normal","normal","normal","high","high","urgent"];
const SLA_HOURS = { urgent: 6, high: 24, normal: 48 };

const rnd = (n) => Math.floor(Math.random() * n);
const pick = (a) => a[rnd(a.length)];
const chance = (p) => Math.random() < p;
const name = () => pick(FIRST) + " " + pick(LAST);
const phone = () => "03" + rnd(5) + "0-" + String(1000000 + rnd(9000000)).slice(0, 7);
const otp = () => String(rnd(1000000)).padStart(6, "0");
const mysqlDate = (d) => d.toISOString().slice(0, 19).replace("T", " ");
const daysAgo = (n) => new Date(Date.now() - n * 86400000);
const addHours = (d, h) => new Date(d.getTime() + h * 3600000);

function hubDistanceKm(aLat, aLng, bLat, bLng) {
    const R = 6371, rad = Math.PI / 180;
    aLat = Number(aLat); aLng = Number(aLng); bLat = Number(bLat); bLng = Number(bLng);
    const dLat = (bLat - aLat) * rad, dLng = (bLng - aLng) * rad;
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(aLat * rad) * Math.cos(bLat * rad) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(h)) * 1.3;
}

function shippingCost(type, weight, priority, km) {
    let c = BASE_PRICE[type] || 250;
    c += Math.round(weight * 35);
    c += priority === "urgent" ? 300 : priority === "high" ? 150 : 0;
    c += Math.round(Math.max(0, km - 5) * 12);
    return c;
}

// Status distribution for 250 parcels (sums ~1.0)
const STATUS_MIX = [
    ["delivered", 0.54], ["pending", 0.12], ["cancelled", 0.07],
    ["in_transit", 0.06], ["dispatched", 0.05], ["assigned", 0.05],
    ["failed", 0.05], ["returned", 0.06],
];
function rollStatus() {
    let r = Math.random(), acc = 0;
    for (const [s, p] of STATUS_MIX) { acc += p; if (r <= acc) return s; }
    return "delivered";
}

async function run() {
    const db = await mysql.createConnection({ ...config, multipleStatements: false });
    console.log(`\nNavix seeding -> "${config.database}"\n`);

    // ---------- Hubs ----------
    let [[{ c: hubCount }]] = await db.query("SELECT COUNT(*) c FROM hubs");
    if (hubCount === 0) {
        await db.query(
            "INSERT INTO hubs (code,name,area,latitude,longitude,is_depot) VALUES ?",
            [HUBS]
        );
        console.log(`  +  ${HUBS.length} hubs`);
    } else { console.log(`  =  hubs present (${hubCount})`); }

    const [hubRows] = await db.query("SELECT id,code,latitude,longitude,name,area,is_depot FROM hubs");
    const hubByCode = {};
    hubRows.forEach((h) => (hubByCode[h.code] = h));
    const depot = hubRows.find((h) => h.is_depot === 1) || hubRows[0];
    const deliveryHubs = hubRows.filter((h) => h.is_depot !== 1);

    // ---------- Edges ----------
    let [[{ c: edgeCount }]] = await db.query("SELECT COUNT(*) c FROM hub_edges");
    if (edgeCount === 0) {
        const edgeRows = EDGES.map(([a, b, t]) => {
            const ha = HUBS.find((h) => h[0] === a), hb = HUBS.find((h) => h[0] === b);
            const km = Math.round(hubDistanceKm(ha[3], ha[4], hb[3], hb[4]) * 100) / 100;
            return [hubByCode[a].id, hubByCode[b].id, km, SPEED[t], t];
        });
        await db.query(
            "INSERT INTO hub_edges (from_hub_id,to_hub_id,distance_km,speed_kmh,traffic_level) VALUES ?",
            [edgeRows]
        );
        console.log(`  +  ${edgeRows.length} road edges`);
    } else { console.log(`  =  edges present (${edgeCount})`); }

    // ---------- Vehicles (top up to 8) ----------
    const [[{ c: vcount }]] = await db.query("SELECT COUNT(*) c FROM vehicles");
    const vehicleSeed = [
        ["LEA-4512","Van",25,"available"],["LEB-7781","Mini Truck",40,"available"],
        ["LEC-1290","Motorbike",8,"available"],["LED-3304","Van",25,"maintenance"],
        ["LEE-5567","Mini Truck",40,"available"],["LEF-8820","Motorbike",8,"available"],
        ["LEG-3091","Truck",80,"available"],["LEH-4420","Van",25,"available"],
    ];
    for (const v of vehicleSeed) {
        await db.query(
            "INSERT IGNORE INTO vehicles (vehicle_number,vehicle_type,capacity,status) VALUES (?,?,?,?)", v
        );
    }
    const [vehicles] = await db.query("SELECT id,capacity FROM vehicles");
    console.log(`  =  vehicles ready (${vehicles.length})`);

    // ---------- Users: dispatchers, drivers, customers (NO admins) ----------
    async function ensureUser(full, email, role) {
        const [ex] = await db.query("SELECT id FROM users WHERE email=? LIMIT 1", [email]);
        if (ex.length) return ex[0].id;
        const [r] = await db.query(
            "INSERT INTO users (full_name,email,phone,address,password_hash,role,account_status) VALUES (?,?,?,?,?,?,'active')",
            [full, email, phone(), "Lahore", PASSWORD_HASH, role]
        );
        return r.insertId;
    }

    const dispatcherIds = [];
    for (let i = 1; i <= 2; i++) dispatcherIds.push(await ensureUser("Dispatcher " + i, `dispatcher${i}@navix.local`, "dispatcher"));

    const driverIds = [];
    for (let i = 1; i <= 6; i++) {
        const uid = await ensureUser(name(), `driver${i}@navix.local`, "driver");
        const [dex] = await db.query("SELECT id FROM drivers WHERE user_id=? LIMIT 1", [uid]);
        let did;
        if (dex.length) { did = dex[0].id; }
        else {
            const [r] = await db.query(
                "INSERT INTO drivers (user_id,license_number,availability,capacity,last_latitude,last_longitude) VALUES (?,?,?,?,?,?)",
                [uid, "LHR-DL-" + (10000 + rnd(89999)), "available", 15 + rnd(26), depot.latitude, depot.longitude]
            );
            did = r.insertId;
        }
        driverIds.push(did);
    }

    const customerIds = [];
    for (let i = 1; i <= 30; i++) customerIds.push(await ensureUser(name(), `customer${i}@navix.local`, "customer"));
    console.log(`  =  ${dispatcherIds.length} dispatchers, ${driverIds.length} drivers, ${customerIds.length} customers`);

    // ---------- Parcels ----------
    const [[{ c: pcount }]] = await db.query("SELECT COUNT(*) c FROM parcels");
    if (pcount >= 150 && process.env.FORCE !== "1") {
        console.log(`\n  =  parcels already populated (${pcount}) - skipping generation.`);
        console.log(`     Use FORCE=1 node seeding.js to add another batch.\n`);
        await db.end();
        return;
    }

    const parcels = [];
    for (let i = 0; i < PARCEL_TARGET; i++) {
        const customerId = pick(customerIds);
        const dHub = pick(deliveryHubs);
        const type = pick(PACKAGES);
        const weight = Math.round((0.3 + Math.random() * (type === "large_box" ? 18 : 6)) * 10) / 10;
        const priority = pick(PRIORITIES);
        const km = hubDistanceKm(depot.latitude, depot.longitude, dHub.latitude, dHub.longitude);
        const cost = shippingCost(type, weight, priority, km);
        const status = rollStatus();
        const createdAt = daysAgo(Math.random() * 30);
        const promisedAt = addHours(createdAt, SLA_HOURS[priority]);
        const hasCod = chance(0.5) && type !== "document";
        const cod = hasCod ? 500 + rnd(20) * 250 : 0;
        const tn = "NVX" + mysqlDate(createdAt).slice(2, 10).replace(/-/g, "") +
            Math.random().toString(16).slice(2, 10).toUpperCase();

        let deliveredAt = null, attempts = 0, isReturn = 0, codCollected = 0;
        if (status === "delivered") {
            deliveredAt = addHours(createdAt, 2 + Math.random() * 40);
            codCollected = hasCod ? 1 : 0;
        } else if (status === "failed") { attempts = 1 + rnd(2); }
        else if (status === "returned") { attempts = 3; isReturn = 1; deliveredAt = addHours(createdAt, 40 + Math.random() * 30); }

        parcels.push({
            tn, customerId, type, weight, priority, cost, status, createdAt, promisedAt,
            deliveredAt, cod, codCollected, attempts, isReturn,
            pickupHub: depot.id, deliveryHub: dHub.id, dHub,
            senderName: name(), receiverName: name(),
            receiverPhone: phone(),
            receiverAddress: (10 + rnd(300)) + "-" + pick(["A","B","C","D"]) + ", " + dHub.area,
            otp: otp(),
        });
    }

    const parcelRows = parcels.map((p) => [
        p.tn, p.customerId, p.senderName, phone(), "Navix Central Depot, Kot Lakhpat", p.pickupHub,
        p.receiverName, p.receiverPhone, p.receiverAddress, p.deliveryHub,
        p.type, null, p.weight, p.priority, p.cost, p.cod, p.codCollected, p.otp,
        mysqlDate(p.promisedAt), p.attempts, 3, p.isReturn, p.status,
        p.deliveredAt ? mysqlDate(p.deliveredAt) : null, mysqlDate(p.createdAt),
    ]);
    await db.query(
        `INSERT INTO parcels
         (tracking_number,customer_id,sender_name,sender_phone,sender_address,pickup_hub_id,
          receiver_name,receiver_phone,receiver_address,delivery_hub_id,
          package_type,description,weight,priority,shipping_cost,cod_amount,cod_collected,delivery_otp,
          promised_at,attempt_count,max_attempts,is_return,status,delivered_at,created_at)
         VALUES ?`, [parcelRows]
    );

    // Map tracking -> inserted id + keep our generated meta
    const tnList = parcels.map((p) => p.tn);
    const [idRows] = await db.query(
        "SELECT id,tracking_number FROM parcels WHERE tracking_number IN (?)", [tnList]
    );
    const idByTn = {};
    idRows.forEach((r) => (idByTn[r.tracking_number] = r.id));
    parcels.forEach((p) => (p.id = idByTn[p.tn]));
    console.log(`  +  ${parcels.length} parcels`);

    // ---------- Parcel events (timeline per parcel) ----------
    const events = [];
    const ev = (pid, status, desc, loc, t) => events.push([pid, status, desc, loc, mysqlDate(t)]);
    for (const p of parcels) {
        ev(p.id, "pending", "Order placed. Awaiting route planning at Navix Central Depot.", "Navix Central Depot", p.createdAt);
        if (["assigned","dispatched","in_transit","delivered","failed","returned"].includes(p.status)) {
            ev(p.id, "assigned", "Assigned to an optimised route.", "Navix Central Depot", addHours(p.createdAt, 1));
        }
        if (["dispatched","in_transit","delivered","failed","returned"].includes(p.status)) {
            ev(p.id, "dispatched", "Loaded and dispatched for delivery.", "Navix Central Depot", addHours(p.createdAt, 2));
        }
        if (["in_transit","delivered","failed","returned"].includes(p.status)) {
            ev(p.id, "in_transit", "Out for delivery.", "On the road", addHours(p.createdAt, 3));
        }
        if (p.status === "delivered") {
            ev(p.id, "delivered", "Delivered and received by " + p.receiverName + "." + (p.cod ? " COD of Rs " + p.cod + " collected." : ""), p.receiverAddress, p.deliveredAt);
        } else if (p.status === "failed") {
            ev(p.id, "failed", "Delivery attempt failed: recipient not available. Re-queued.", p.receiverAddress, addHours(p.createdAt, 4));
        } else if (p.status === "returned") {
            ev(p.id, "returned", "Returned to origin after 3 failed attempts.", p.receiverAddress, p.deliveredAt);
        } else if (p.status === "cancelled") {
            ev(p.id, "cancelled", "Cancelled by the customer.", null, addHours(p.createdAt, 1));
        }
    }
    for (let i = 0; i < events.length; i += 500) {
        await db.query("INSERT INTO parcel_events (parcel_id,status,description,location,event_time) VALUES ?", [events.slice(i, i + 500)]);
    }
    console.log(`  +  ${events.length} parcel events`);

    // ---------- Routes + deliveries + stops + locations ----------
    const routed = parcels.filter((p) => ["assigned","dispatched","in_transit","delivered","failed","returned"].includes(p.status));
    let routeSeq = 0, deliveries = 0, stops = 0, locs = 0;
    const locationRows = [];
    const settleByDriver = {};

    for (let i = 0; i < routed.length; i += 10) {
        const batch = routed.slice(i, i + 10);
        const driverId = pick(driverIds);
        const vehicle = pick(vehicles);
        const dispatcherId = pick(dispatcherIds);
        routeSeq++;

        // Route status from the batch's dominant parcel status.
        const anyActive = batch.some((p) => ["in_transit"].includes(p.status));
        const anyOpen = batch.some((p) => ["assigned","dispatched"].includes(p.status));
        const routeStatus = anyActive ? "in_progress" : anyOpen ? "dispatched" : "completed";
        const createdAt = batch[0].createdAt;
        const totalKm = Math.round(batch.reduce((s) => s + 2 + Math.random() * 5, 0) * 100) / 100;

        const [rr] = await db.query(
            `INSERT INTO routes
             (route_name,dispatcher_id,driver_id,vehicle_id,depot_hub_id,route_status,algorithm,optimize_by,
              total_distance,estimated_minutes,nodes_explored,compute_ms,started_at,completed_at,created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)`,
            [
                "RT-" + mysqlDate(createdAt).slice(2, 10).replace(/-/g, "") + "-" + String(routeSeq).padStart(3, "0"),
                dispatcherId, driverId, vehicle.id, depot.id, routeStatus,
                pick(["dijkstra", "astar"]), pick(["distance", "time"]),
                totalKm, Math.round(totalKm * 2.2), 8 + rnd(18), Math.round(Math.random() * 40 * 1000) / 1000,
                mysqlDate(addHours(createdAt, 2)),
                routeStatus === "completed" ? mysqlDate(addHours(createdAt, 6)) : null,
                mysqlDate(createdAt),
            ]
        );
        const routeId = rr.insertId;

        let order = 0;
        for (const p of batch) {
            order++;
            const dStatus = p.status === "delivered" ? "delivered"
                : (p.status === "failed" || p.status === "returned") ? "failed"
                : p.status === "in_transit" ? "in_transit"
                : p.status;
            const [dr] = await db.query(
                `INSERT INTO deliveries
                 (parcel_id,driver_id,vehicle_id,delivery_status,cod_amount,cod_collected,assigned_at,completed_at,recipient_name)
                 VALUES (?,?,?,?,?,?,?,?,?)`,
                [
                    p.id, driverId, vehicle.id, dStatus, p.cod, p.codCollected,
                    mysqlDate(addHours(createdAt, 1)),
                    p.deliveredAt ? mysqlDate(p.deliveredAt) : null,
                    p.status === "delivered" ? p.receiverName : null,
                ]
            );
            deliveries++;
            const stopStatus = p.status === "delivered" ? "completed"
                : (p.status === "failed" || p.status === "returned") ? "failed" : "pending";
            await db.query(
                `INSERT INTO route_stops
                 (route_id,delivery_id,hub_id,stop_order,address,latitude,longitude,path_index,leg_distance_km,stop_status,completed_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)`,
                [
                    routeId, dr.insertId, p.deliveryHub, order, p.receiverAddress,
                    p.dHub.latitude, p.dHub.longitude, order, Math.round((2 + Math.random() * 4) * 100) / 100,
                    stopStatus, p.deliveredAt ? mysqlDate(p.deliveredAt) : null,
                ]
            );
            stops++;

            if (p.status === "delivered" && p.cod > 0) {
                settleByDriver[driverId] = settleByDriver[driverId] || { count: 0, total: 0, ids: [] };
                settleByDriver[driverId].count++;
                settleByDriver[driverId].total += p.cod;
                settleByDriver[driverId].ids.push(dr.insertId);
            }
        }

        // GPS breadcrumb for in-progress routes
        if (routeStatus === "in_progress") {
            let lat = Number(depot.latitude), lng = Number(depot.longitude);
            for (let k = 0; k < 8; k++) {
                lat += (Math.random() - 0.5) * 0.01; lng += (Math.random() - 0.5) * 0.01;
                locationRows.push([driverId, routeId, lat, lng, 10 + rnd(40), "simulation", mysqlDate(addHours(createdAt, 3 + k * 0.1))]);
                locs++;
            }
            await db.query("UPDATE drivers SET availability='busy', last_latitude=?, last_longitude=?, last_seen_at=NOW() WHERE id=?", [lat, lng, driverId]);
            await db.query("UPDATE vehicles SET status='in_use' WHERE id=?", [vehicle.id]);
        }
    }
    if (locationRows.length) {
        await db.query("INSERT INTO driver_locations (driver_id,route_id,latitude,longitude,speed_kmh,source,recorded_at) VALUES ?", [locationRows]);
    }
    console.log(`  +  ${routeSeq} routes, ${deliveries} deliveries, ${stops} stops, ${locs} GPS pings`);

    // ---------- COD settlements (settle ~half of the drivers' collected cash) ----------
    let settled = 0;
    const settleDrivers = Object.keys(settleByDriver).slice(0, Math.ceil(Object.keys(settleByDriver).length / 2));
    for (const did of settleDrivers) {
        const s = settleByDriver[did];
        const [sr] = await db.query(
            `INSERT INTO settlements (driver_id,reference,parcel_count,total_expected,total_collected,settled_by,note)
             VALUES (?,?,?,?,?,?,?)`,
            [did, "STL-" + Date.now().toString(36).toUpperCase() + "-" + did, s.count, s.total, s.total, null, "Seeded end-of-day settlement"]
        );
        await db.query(`UPDATE deliveries SET settlement_id=? WHERE id IN (?)`, [sr.insertId, s.ids]);
        settled++;
    }
    console.log(`  +  ${settled} COD settlements`);

    // ---------- Notifications ----------
    const notes = [];
    for (const p of parcels.filter((x) => x.status === "delivered").slice(0, 60)) {
        notes.push([p.customerId, "Parcel delivered", p.tn + " was delivered. Thank you for shipping with Navix!", "track.php?tracking_number=" + p.tn, 1, mysqlDate(p.deliveredAt)]);
    }
    for (const p of parcels.filter((x) => x.status === "in_transit").slice(0, 20)) {
        notes.push([p.customerId, "Out for delivery", p.tn + " is on the way.", "track.php?tracking_number=" + p.tn, 0, mysqlDate(addHours(p.createdAt, 3))]);
    }
    if (notes.length) {
        await db.query("INSERT INTO notifications (user_id,title,message,link,is_read,created_at) VALUES ?", [notes]);
    }
    console.log(`  +  ${notes.length} notifications`);

    // ---------- Summary ----------
    const [[tot]] = await db.query(
        `SELECT
            (SELECT COUNT(*) FROM parcels) parcels,
            (SELECT COUNT(*) FROM parcel_events) events,
            (SELECT COUNT(*) FROM routes) routes,
            (SELECT COUNT(*) FROM deliveries) deliveries,
            (SELECT COUNT(*) FROM users WHERE role<>'admin') users`
    );
    console.log(`\nDone. parcels=${tot.parcels}, events=${tot.events}, routes=${tot.routes}, deliveries=${tot.deliveries}, non-admin users=${tot.users}`);
    console.log(`All seeded logins use password: password123\n`);

    await db.end();
}

run().catch((err) => {
    console.error("\nSeeding error:", err.message);
    console.error("Run migration.js first, and check DB credentials.\n");
    process.exit(1);
});
