/*
 * =====================================================================
 * NAVIX / ROUTEWISE  -  Database migration  (database: routewise_db)
 * =====================================================================
 * Brings routewise_db fully up to date, whether it is brand new or an
 * older version:
 *   1. creates any missing table (in foreign-key order),
 *   2. adds any missing column to tables that already exist (COD, OTP,
 *      SLA, re-attempts, RTO, settlements),
 *   3. seeds a few basic vehicles if the fleet is empty.
 * NON-DESTRUCTIVE and safe to re-run: existing tables, columns and rows
 * are never dropped or overwritten.
 *
 * Usage:
 *   cd scripts
 *   npm install
 *   node migration.js
 *
 * Config falls back to app/config/database.php defaults; override with env:
 *   DB_HOST=127.0.0.1 DB_PORT=3306 DB_USER=root DB_PASS=secret DB_NAME=routewise_db node migration.js
 * =====================================================================
 */

const mysql = require("mysql2/promise");

const config = {
    host: process.env.DB_HOST || "127.0.0.1",
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || "root",
    password: process.env.DB_PASS || "",
    database: process.env.DB_NAME || "routewise_db",
};

// ---------------------------------------------------------------------
// 1) TABLES  (ordered so a table is created after the tables it needs)
// ---------------------------------------------------------------------
const tables = [
    {
        name: "users",
        sql: `CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            full_name VARCHAR(100) NOT NULL,
                                                email VARCHAR(150) NOT NULL,
                                                phone VARCHAR(20) NULL DEFAULT NULL,
                                                address VARCHAR(255) NULL DEFAULT NULL,
                                                password_hash VARCHAR(255) NOT NULL,
                                                role ENUM('admin','dispatcher','driver','customer') NOT NULL DEFAULT 'customer',
                                                account_status ENUM('active','suspended','disabled') NOT NULL DEFAULT 'active',
                                                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                PRIMARY KEY (id),
                                                UNIQUE KEY uq_users_email (email),
                                                KEY idx_users_role (role),
                                                KEY idx_users_account_status (account_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
    },
{
    name: "remember_tokens",
    sql: `CREATE TABLE IF NOT EXISTS remember_tokens (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        selector VARCHAR(64) NOT NULL,
                                                      token_hash VARCHAR(255) NOT NULL,
                                                      expires_at DATETIME NOT NULL,
                                                      last_used_at DATETIME NULL DEFAULT NULL,
                                                      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                      PRIMARY KEY (id),
                                                      UNIQUE KEY uq_remember_tokens_selector (selector),
                                                      KEY idx_remember_tokens_user_id (user_id),
                                                      CONSTRAINT fk_remember_tokens_user FOREIGN KEY (user_id)
                                                      REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "drivers",
    sql: `CREATE TABLE IF NOT EXISTS drivers (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        license_number VARCHAR(100) NULL DEFAULT NULL,
                                              availability ENUM('available','busy','unavailable') NOT NULL DEFAULT 'available',
                                              capacity INT UNSIGNED NOT NULL DEFAULT 20,
                                              last_latitude DECIMAL(10,7) NULL DEFAULT NULL,
                                              last_longitude DECIMAL(10,7) NULL DEFAULT NULL,
                                              last_seen_at DATETIME NULL DEFAULT NULL,
                                              PRIMARY KEY (id),
                                              UNIQUE KEY uq_drivers_user_id (user_id),
                                              UNIQUE KEY uq_drivers_license_number (license_number),
                                              CONSTRAINT fk_drivers_user FOREIGN KEY (user_id)
                                              REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "vehicles",
    sql: `CREATE TABLE IF NOT EXISTS vehicles (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        vehicle_number VARCHAR(50) NOT NULL,
                                               vehicle_type VARCHAR(50) NOT NULL,
                                               capacity INT UNSIGNED NOT NULL DEFAULT 20,
                                               status ENUM('available','in_use','maintenance') NOT NULL DEFAULT 'available',
                                               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                               PRIMARY KEY (id),
                                               UNIQUE KEY uq_vehicles_vehicle_number (vehicle_number),
                                               KEY idx_vehicles_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "hubs",
    sql: `CREATE TABLE IF NOT EXISTS hubs (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        code VARCHAR(10) NOT NULL,
                                           name VARCHAR(100) NOT NULL,
                                           area VARCHAR(100) NOT NULL,
                                           latitude DECIMAL(10,7) NOT NULL,
                                           longitude DECIMAL(10,7) NOT NULL,
                                           is_depot TINYINT(1) NOT NULL DEFAULT 0,
                                           PRIMARY KEY (id),
                                           UNIQUE KEY uq_hubs_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "hub_edges",
    sql: `CREATE TABLE IF NOT EXISTS hub_edges (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        from_hub_id INT UNSIGNED NOT NULL,
        to_hub_id INT UNSIGNED NOT NULL,
        distance_km DECIMAL(8,2) NOT NULL,
                                                speed_kmh INT UNSIGNED NOT NULL DEFAULT 35,
                                                traffic_level ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
                                                is_active TINYINT(1) NOT NULL DEFAULT 1,
                                                PRIMARY KEY (id),
                                                UNIQUE KEY uq_hub_edges_pair (from_hub_id, to_hub_id),
                                                CONSTRAINT fk_hub_edges_from FOREIGN KEY (from_hub_id)
                                                REFERENCES hubs (id) ON DELETE CASCADE ON UPDATE CASCADE,
                                                CONSTRAINT fk_hub_edges_to FOREIGN KEY (to_hub_id)
                                                REFERENCES hubs (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "parcels",
    sql: `CREATE TABLE IF NOT EXISTS parcels (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        tracking_number VARCHAR(50) NOT NULL,
                                              customer_id INT UNSIGNED NOT NULL,
                                              sender_name VARCHAR(100) NOT NULL,
                                              sender_phone VARCHAR(20) NULL DEFAULT NULL,
                                              sender_address VARCHAR(255) NOT NULL,
                                              pickup_hub_id INT UNSIGNED NULL DEFAULT NULL,
                                              receiver_name VARCHAR(100) NOT NULL,
                                              receiver_phone VARCHAR(20) NULL DEFAULT NULL,
                                              receiver_address VARCHAR(255) NOT NULL,
                                              delivery_hub_id INT UNSIGNED NULL DEFAULT NULL,
                                              package_type ENUM('document','small_box','medium_box','large_box','fragile') NOT NULL DEFAULT 'small_box',
                                              description VARCHAR(255) NULL DEFAULT NULL,
                                              weight DECIMAL(8,2) NOT NULL DEFAULT 0.00,
                                              priority ENUM('normal','high','urgent') NOT NULL DEFAULT 'normal',
                                              shipping_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                                              cod_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                                              cod_collected TINYINT(1) NOT NULL DEFAULT 0,
                                              delivery_otp VARCHAR(6) NULL DEFAULT NULL,
                                              promised_at DATETIME NULL DEFAULT NULL,
                                              attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
                                              max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
                                              is_return TINYINT(1) NOT NULL DEFAULT 0,
                                              status ENUM('pending','assigned','dispatched','in_transit','delivered','failed','cancelled','returned') NOT NULL DEFAULT 'pending',
                                              delivered_at DATETIME NULL DEFAULT NULL,
                                              created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                              PRIMARY KEY (id),
                                              UNIQUE KEY uq_parcels_tracking_number (tracking_number),
                                              KEY idx_parcels_customer_id (customer_id),
                                              KEY idx_parcels_status (status),
                                              KEY idx_parcels_created_at (created_at),
                                              CONSTRAINT fk_parcels_customer FOREIGN KEY (customer_id)
                                              REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
                                              CONSTRAINT fk_parcels_pickup_hub FOREIGN KEY (pickup_hub_id)
                                              REFERENCES hubs (id) ON DELETE SET NULL ON UPDATE CASCADE,
                                              CONSTRAINT fk_parcels_delivery_hub FOREIGN KEY (delivery_hub_id)
                                              REFERENCES hubs (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "parcel_events",
    sql: `CREATE TABLE IF NOT EXISTS parcel_events (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        parcel_id INT UNSIGNED NOT NULL,
        status VARCHAR(50) NOT NULL,
                                                    description TEXT NULL DEFAULT NULL,
                                                    location VARCHAR(150) NULL DEFAULT NULL,
                                                    event_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                    PRIMARY KEY (id),
                                                    KEY idx_parcel_events_parcel_id (parcel_id),
                                                    KEY idx_parcel_events_event_time (event_time),
                                                    CONSTRAINT fk_parcel_events_parcel FOREIGN KEY (parcel_id)
                                                    REFERENCES parcels (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "routes",
    sql: `CREATE TABLE IF NOT EXISTS routes (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        route_name VARCHAR(100) NOT NULL,
                                             dispatcher_id INT UNSIGNED NOT NULL,
                                             driver_id INT UNSIGNED NULL DEFAULT NULL,
                                             vehicle_id INT UNSIGNED NULL DEFAULT NULL,
                                             depot_hub_id INT UNSIGNED NULL DEFAULT NULL,
                                             route_status ENUM('planned','dispatched','in_progress','completed','cancelled') NOT NULL DEFAULT 'planned',
                                             algorithm ENUM('dijkstra','astar') NOT NULL DEFAULT 'dijkstra',
                                             optimize_by ENUM('distance','time') NOT NULL DEFAULT 'distance',
                                             total_distance DECIMAL(10,2) NULL DEFAULT NULL,
                                             estimated_minutes INT UNSIGNED NULL DEFAULT NULL,
                                             nodes_explored INT UNSIGNED NOT NULL DEFAULT 0,
                                             compute_ms DECIMAL(10,3) NOT NULL DEFAULT 0,
                                             path_json MEDIUMTEXT NULL,
                                             hub_path_json TEXT NULL,
                                             started_at DATETIME NULL DEFAULT NULL,
                                             completed_at DATETIME NULL DEFAULT NULL,
                                             created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                             PRIMARY KEY (id),
                                             UNIQUE KEY uq_routes_route_name (route_name),
                                             KEY idx_routes_dispatcher_id (dispatcher_id),
                                             KEY idx_routes_route_status (route_status),
                                             CONSTRAINT fk_routes_dispatcher FOREIGN KEY (dispatcher_id)
                                             REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
                                             CONSTRAINT fk_routes_driver FOREIGN KEY (driver_id)
                                             REFERENCES drivers (id) ON DELETE SET NULL ON UPDATE CASCADE,
                                             CONSTRAINT fk_routes_vehicle FOREIGN KEY (vehicle_id)
                                             REFERENCES vehicles (id) ON DELETE SET NULL ON UPDATE CASCADE,
                                             CONSTRAINT fk_routes_depot FOREIGN KEY (depot_hub_id)
                                             REFERENCES hubs (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "deliveries",
    sql: `CREATE TABLE IF NOT EXISTS deliveries (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        parcel_id INT UNSIGNED NOT NULL,
        driver_id INT UNSIGNED NOT NULL,
        vehicle_id INT UNSIGNED NOT NULL,
        delivery_status ENUM('assigned','dispatched','in_transit','delivered','failed') NOT NULL DEFAULT 'assigned',
                                                 cod_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                                                 cod_collected TINYINT(1) NOT NULL DEFAULT 0,
                                                 settlement_id INT UNSIGNED NULL DEFAULT NULL,
                                                 assigned_at DATETIME NULL DEFAULT NULL,
                                                 completed_at DATETIME NULL DEFAULT NULL,
                                                 failure_reason TEXT NULL DEFAULT NULL,
                                                 recipient_name VARCHAR(100) NULL DEFAULT NULL,
                                                 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                 PRIMARY KEY (id),
                                                 KEY idx_deliveries_parcel_id (parcel_id),
                                                 KEY idx_deliveries_driver_id (driver_id),
                                                 KEY idx_deliveries_status (delivery_status),
                                                 CONSTRAINT fk_deliveries_parcel FOREIGN KEY (parcel_id)
                                                 REFERENCES parcels (id) ON DELETE RESTRICT ON UPDATE CASCADE,
                                                 CONSTRAINT fk_deliveries_driver FOREIGN KEY (driver_id)
                                                 REFERENCES drivers (id) ON DELETE RESTRICT ON UPDATE CASCADE,
                                                 CONSTRAINT fk_deliveries_vehicle FOREIGN KEY (vehicle_id)
                                                 REFERENCES vehicles (id) ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "route_stops",
    sql: `CREATE TABLE IF NOT EXISTS route_stops (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        route_id INT UNSIGNED NOT NULL,
        delivery_id INT UNSIGNED NOT NULL,
        hub_id INT UNSIGNED NULL DEFAULT NULL,
        stop_order INT UNSIGNED NOT NULL DEFAULT 1,
        address VARCHAR(255) NOT NULL,
                                                  latitude DECIMAL(10,7) NULL DEFAULT NULL,
                                                  longitude DECIMAL(10,7) NULL DEFAULT NULL,
                                                  path_index INT UNSIGNED NOT NULL DEFAULT 0,
                                                  leg_distance_km DECIMAL(8,2) NOT NULL DEFAULT 0,
                                                  stop_status ENUM('pending','arrived','completed','failed') NOT NULL DEFAULT 'pending',
                                                  arrived_at DATETIME NULL DEFAULT NULL,
                                                  completed_at DATETIME NULL DEFAULT NULL,
                                                  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                  PRIMARY KEY (id),
                                                  KEY idx_route_stops_route_id (route_id),
                                                  KEY idx_route_stops_delivery_id (delivery_id),
                                                  CONSTRAINT fk_route_stops_route FOREIGN KEY (route_id)
                                                  REFERENCES routes (id) ON DELETE CASCADE ON UPDATE CASCADE,
                                                  CONSTRAINT fk_route_stops_delivery FOREIGN KEY (delivery_id)
                                                  REFERENCES deliveries (id) ON DELETE CASCADE ON UPDATE CASCADE,
                                                  CONSTRAINT fk_route_stops_hub FOREIGN KEY (hub_id)
                                                  REFERENCES hubs (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "driver_locations",
    sql: `CREATE TABLE IF NOT EXISTS driver_locations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        driver_id INT UNSIGNED NOT NULL,
        route_id INT UNSIGNED NULL DEFAULT NULL,
        latitude DECIMAL(10,7) NOT NULL,
                                                       longitude DECIMAL(10,7) NOT NULL,
                                                       speed_kmh DECIMAL(6,2) NULL DEFAULT NULL,
                                                       source ENUM('gps','simulation') NOT NULL DEFAULT 'gps',
                                                       recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                       PRIMARY KEY (id),
                                                       KEY idx_driver_locations_driver (driver_id, recorded_at),
                                                       KEY idx_driver_locations_route (route_id),
                                                       CONSTRAINT fk_driver_locations_driver FOREIGN KEY (driver_id)
                                                       REFERENCES drivers (id) ON DELETE CASCADE ON UPDATE CASCADE,
                                                       CONSTRAINT fk_driver_locations_route FOREIGN KEY (route_id)
                                                       REFERENCES routes (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "notifications",
    sql: `CREATE TABLE IF NOT EXISTS notifications (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        title VARCHAR(150) NOT NULL,
                                                    message TEXT NOT NULL,
                                                    link VARCHAR(255) NULL DEFAULT NULL,
                                                    is_read TINYINT(1) NOT NULL DEFAULT 0,
                                                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                    PRIMARY KEY (id),
                                                    KEY idx_notifications_user_id (user_id, is_read),
                                                    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
                                                    REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
{
    name: "settlements",
    sql: `CREATE TABLE IF NOT EXISTS settlements (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        driver_id INT UNSIGNED NOT NULL,
        reference VARCHAR(40) NOT NULL,
                                                  parcel_count INT UNSIGNED NOT NULL DEFAULT 0,
                                                  total_expected DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                                                  total_collected DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                                                  status ENUM('settled') NOT NULL DEFAULT 'settled',
                                                  settled_by INT UNSIGNED NULL DEFAULT NULL,
                                                  note VARCHAR(255) NULL DEFAULT NULL,
                                                  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                                                  PRIMARY KEY (id),
                                                  UNIQUE KEY uq_settlements_reference (reference),
                                                  KEY idx_settlements_driver (driver_id),
                                                  CONSTRAINT fk_settlements_driver FOREIGN KEY (driver_id)
                                                  REFERENCES drivers (id) ON DELETE CASCADE ON UPDATE CASCADE,
                                                  CONSTRAINT fk_settlements_admin FOREIGN KEY (settled_by)
                                                  REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;`,
},
];

// ---------------------------------------------------------------------
// 2) COLUMN PATCHES  (added only if the table already existed without them)
//    Written portably: we check information_schema first, then ALTER,
//    so it works on both MySQL 8 and MariaDB.
// ---------------------------------------------------------------------
const columnPatches = [
    { table: "parcels",    column: "cod_amount",    ddl: "ADD COLUMN cod_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER shipping_cost" },
    { table: "parcels",    column: "cod_collected", ddl: "ADD COLUMN cod_collected TINYINT(1) NOT NULL DEFAULT 0 AFTER cod_amount" },
    { table: "parcels",    column: "delivery_otp",  ddl: "ADD COLUMN delivery_otp VARCHAR(6) NULL DEFAULT NULL AFTER cod_collected" },
    { table: "parcels",    column: "promised_at",   ddl: "ADD COLUMN promised_at DATETIME NULL DEFAULT NULL AFTER delivery_otp" },
{ table: "parcels",    column: "attempt_count", ddl: "ADD COLUMN attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER promised_at" },
{ table: "parcels",    column: "max_attempts",  ddl: "ADD COLUMN max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER attempt_count" },
{ table: "parcels",    column: "is_return",     ddl: "ADD COLUMN is_return TINYINT(1) NOT NULL DEFAULT 0 AFTER max_attempts" },
{ table: "deliveries", column: "cod_amount",    ddl: "ADD COLUMN cod_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER delivery_status" },
{ table: "deliveries", column: "cod_collected", ddl: "ADD COLUMN cod_collected TINYINT(1) NOT NULL DEFAULT 0 AFTER cod_amount" },
{ table: "deliveries", column: "settlement_id", ddl: "ADD COLUMN settlement_id INT UNSIGNED NULL DEFAULT NULL AFTER cod_collected" },
];

// The parcels.status ENUM gained a 'returned' value. MODIFY is idempotent.
const enumPatches = [
    {
        table: "parcels",
        column: "status",
        ddl: "MODIFY COLUMN status ENUM('pending','assigned','dispatched','in_transit','delivered','failed','cancelled','returned') NOT NULL DEFAULT 'pending'",
    },
];

// ---------------------------------------------------------------------
// 3) BASIC VEHICLE DATA  (inserted only when the fleet is empty)
// ---------------------------------------------------------------------
const seedVehicles = [
    ["LEA-4512", "Van", 25, "available"],
["LEB-7781", "Mini Truck", 40, "available"],
["LEC-1290", "Motorbike", 8, "available"],
["LED-3304", "Van", 25, "maintenance"],
];

async function columnExists(db, table, column) {
    const [rows] = await db.query(
        `SELECT 1 FROM information_schema.columns
        WHERE table_schema = ? AND table_name = ? AND column_name = ? LIMIT 1`,
        [config.database, table, column]
    );
    return rows.length > 0;
}

async function tableExists(db, table) {
    const [rows] = await db.query(
        `SELECT 1 FROM information_schema.tables
        WHERE table_schema = ? AND table_name = ? LIMIT 1`,
        [config.database, table]
    );
    return rows.length > 0;
}

async function migrate() {
    // Connect without a database so we can create it if missing.
    const root = await mysql.createConnection({
        host: config.host, port: config.port, user: config.user,
        password: config.password, multipleStatements: false,
    });
    await root.query(
        `CREATE DATABASE IF NOT EXISTS \`${config.database}\`
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
    );
    await root.end();

    const db = await mysql.createConnection({
        host: config.host, port: config.port, user: config.user,
        password: config.password, database: config.database, multipleStatements: false,
    });

    console.log(`\nNavix migration -> database "${config.database}" on ${config.host}:${config.port}\n`);

    // --- Tables ---
    const existingTables = new Set();
    for (const t of tables) {
        if (await tableExists(db, t.name)) existingTables.add(t.name);
    }

    let created = 0, skipped = 0;
    for (const table of tables) {
        try {
            await db.query(table.sql);
            if (existingTables.has(table.name)) {
                console.log(`  =  table ${table.name.padEnd(18)} already exists`);
                skipped++;
            } else {
                console.log(`  +  table ${table.name.padEnd(18)} created`);
                created++;
            }
        } catch (err) {
            console.error(`  !  table ${table.name.padEnd(18)} FAILED: ${err.message}`);
            await db.end();
            process.exit(1);
        }
    }

    // --- Column patches (older databases only) ---
    let added = 0;
    for (const patch of columnPatches) {
        if (!(await tableExists(db, patch.table))) continue;
        if (await columnExists(db, patch.table, patch.column)) continue;
        try {
            await db.query(`ALTER TABLE \`${patch.table}\` ${patch.ddl}`);
            console.log(`  +  column ${patch.table}.${patch.column} added`);
            added++;
        } catch (err) {
            console.error(`  !  column ${patch.table}.${patch.column} FAILED: ${err.message}`);
        }
    }

    // --- Enum widenings (idempotent) ---
    for (const patch of enumPatches) {
        if (!(await tableExists(db, patch.table))) continue;
        try {
            await db.query(`ALTER TABLE \`${patch.table}\` ${patch.ddl}`);
            console.log(`  ~  enum   ${patch.table}.${patch.column} ensured up to date`);
        } catch (err) {
            console.error(`  !  enum   ${patch.table}.${patch.column} FAILED: ${err.message}`);
        }
    }

    // --- Seed basic vehicles when the fleet is empty ---
    const [countRows] = await db.query(`SELECT COUNT(*) AS c FROM vehicles`);
    if (Number(countRows[0].c) === 0) {
        await db.query(
            `INSERT INTO vehicles (vehicle_number, vehicle_type, capacity, status) VALUES ?`,
                       [seedVehicles]
        );
        console.log(`  +  seeded ${seedVehicles.length} basic vehicles`);
    } else {
        console.log(`  =  vehicles already present (${countRows[0].c}) - not seeding`);
    }

    console.log(`\nDone. ${created} tables created, ${skipped} present, ${added} columns added.\n`);
    await db.end();
}

migrate().catch((err) => {
    console.error("\nMigration error:", err.message);
    console.error("Check that MySQL is running and the credentials in the env / defaults are correct.\n");
    process.exit(1);
});
