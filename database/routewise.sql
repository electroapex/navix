-- =====================================================================
-- NAVIX / ROUTEWISE  -  AI-Powered Logistics Route Optimization Platform
-- Full schema for MySQL 8 / MariaDB 10.4+
--
-- Import order:  1) routewise.sql   2) seed_data.sql
--   mysql -u root < database/routewise.sql
--   mysql -u root routewise_db < database/seed_data.sql
-- (or import both files in phpMyAdmin)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS routewise_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE routewise_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS driver_locations;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS route_stops;
DROP TABLE IF EXISTS deliveries;
DROP TABLE IF EXISTS routes;
DROP TABLE IF EXISTS parcel_events;
DROP TABLE IF EXISTS parcels;
DROP TABLE IF EXISTS hub_edges;
DROP TABLE IF EXISTS hubs;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS drivers;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- USERS (four roles: admin, dispatcher, driver, customer)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NULL DEFAULT NULL,
    address VARCHAR(255) NULL DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'dispatcher', 'driver', 'customer') NOT NULL DEFAULT 'customer',
    account_status ENUM('active', 'suspended', 'disabled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_account_status (account_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE remember_tokens (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- FLEET
-- ---------------------------------------------------------------------
CREATE TABLE drivers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    license_number VARCHAR(100) NULL DEFAULT NULL,
    availability ENUM('available', 'busy', 'unavailable') NOT NULL DEFAULT 'available',
    capacity INT UNSIGNED NOT NULL DEFAULT 20,
    last_latitude DECIMAL(10, 7) NULL DEFAULT NULL,
    last_longitude DECIMAL(10, 7) NULL DEFAULT NULL,
    last_seen_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_drivers_user_id (user_id),
    UNIQUE KEY uq_drivers_license_number (license_number),
    CONSTRAINT fk_drivers_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    vehicle_number VARCHAR(50) NOT NULL,
    vehicle_type VARCHAR(50) NOT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 20,
    status ENUM('available', 'in_use', 'maintenance') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicles_vehicle_number (vehicle_number),
    KEY idx_vehicles_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ROAD NETWORK GRAPH  (vertices = hubs, edges = road links)
-- Used by the PHP Graph / MinHeap / Dijkstra / A* classes.
-- ---------------------------------------------------------------------
CREATE TABLE hubs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    area VARCHAR(100) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    is_depot TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hubs_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hub_edges (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    from_hub_id INT UNSIGNED NOT NULL,
    to_hub_id INT UNSIGNED NOT NULL,
    distance_km DECIMAL(8, 2) NOT NULL,
    speed_kmh INT UNSIGNED NOT NULL DEFAULT 35,
    traffic_level ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hub_edges_pair (from_hub_id, to_hub_id),
    CONSTRAINT fk_hub_edges_from FOREIGN KEY (from_hub_id)
        REFERENCES hubs (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_hub_edges_to FOREIGN KEY (to_hub_id)
        REFERENCES hubs (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- PARCELS
-- ---------------------------------------------------------------------
CREATE TABLE parcels (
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
    package_type ENUM('document', 'small_box', 'medium_box', 'large_box', 'fragile') NOT NULL DEFAULT 'small_box',
    description VARCHAR(255) NULL DEFAULT NULL,
    weight DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
    priority ENUM('normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    shipping_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    cod_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    cod_collected TINYINT(1) NOT NULL DEFAULT 0,
    delivery_otp VARCHAR(6) NULL DEFAULT NULL,
    promised_at DATETIME NULL DEFAULT NULL,
    attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
    is_return TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('pending', 'assigned', 'dispatched', 'in_transit', 'delivered', 'failed', 'cancelled', 'returned') NOT NULL DEFAULT 'pending',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parcel_events (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ROUTES  (one optimised trip = one driver + one vehicle)
-- path_json holds the full [[lat,lng],...] road path the algorithm chose.
-- ---------------------------------------------------------------------
CREATE TABLE routes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    route_name VARCHAR(100) NOT NULL,
    dispatcher_id INT UNSIGNED NOT NULL,
    driver_id INT UNSIGNED NULL DEFAULT NULL,
    vehicle_id INT UNSIGNED NULL DEFAULT NULL,
    depot_hub_id INT UNSIGNED NULL DEFAULT NULL,
    route_status ENUM('planned', 'dispatched', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'planned',
    algorithm ENUM('dijkstra', 'astar') NOT NULL DEFAULT 'dijkstra',
    optimize_by ENUM('distance', 'time') NOT NULL DEFAULT 'distance',
    total_distance DECIMAL(10, 2) NULL DEFAULT NULL,
    estimated_minutes INT UNSIGNED NULL DEFAULT NULL,
    nodes_explored INT UNSIGNED NOT NULL DEFAULT 0,
    compute_ms DECIMAL(10, 3) NOT NULL DEFAULT 0,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE deliveries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parcel_id INT UNSIGNED NOT NULL,
    driver_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    delivery_status ENUM('assigned', 'dispatched', 'in_transit', 'delivered', 'failed') NOT NULL DEFAULT 'assigned',
    cod_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE route_stops (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    route_id INT UNSIGNED NOT NULL,
    delivery_id INT UNSIGNED NOT NULL,
    hub_id INT UNSIGNED NULL DEFAULT NULL,
    stop_order INT UNSIGNED NOT NULL DEFAULT 1,
    address VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 7) NULL DEFAULT NULL,
    longitude DECIMAL(10, 7) NULL DEFAULT NULL,
    path_index INT UNSIGNED NOT NULL DEFAULT 0,
    leg_distance_km DECIMAL(8, 2) NOT NULL DEFAULT 0,
    stop_status ENUM('pending', 'arrived', 'completed', 'failed') NOT NULL DEFAULT 'pending',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- LIVE TRACKING  (GPS / simulated pings from the driver app)
-- ---------------------------------------------------------------------
CREATE TABLE driver_locations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    driver_id INT UNSIGNED NOT NULL,
    route_id INT UNSIGNED NULL DEFAULT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    speed_kmh DECIMAL(6, 2) NULL DEFAULT NULL,
    source ENUM('gps', 'simulation') NOT NULL DEFAULT 'gps',
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_driver_locations_driver (driver_id, recorded_at),
    KEY idx_driver_locations_route (route_id),
    CONSTRAINT fk_driver_locations_driver FOREIGN KEY (driver_id)
        REFERENCES drivers (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_driver_locations_route FOREIGN KEY (route_id)
        REFERENCES routes (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settlements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    driver_id INT UNSIGNED NOT NULL,
    reference VARCHAR(40) NOT NULL,
    parcel_count INT UNSIGNED NOT NULL DEFAULT 0,
    total_expected DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    total_collected DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
