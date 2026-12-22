-- =====================================================================
-- NAVIX / ROUTEWISE  -  Feature upgrade migration
-- COD, delivery OTP, SLA, re-attempts, RTO, COD settlements.
-- Safe to re-run on MariaDB 10.2+ (XAMPP/Laragon) thanks to IF NOT EXISTS.
--   mysql -u root routewise_db < database/upgrade_features.sql
-- =====================================================================

USE routewise_db;

-- Parcels: cash-on-delivery, delivery OTP, SLA deadline, re-attempt counters.
ALTER TABLE parcels
    ADD COLUMN IF NOT EXISTS cod_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER shipping_cost,
    ADD COLUMN IF NOT EXISTS cod_collected TINYINT(1) NOT NULL DEFAULT 0 AFTER cod_amount,
    ADD COLUMN IF NOT EXISTS delivery_otp VARCHAR(6) NULL DEFAULT NULL AFTER cod_collected,
    ADD COLUMN IF NOT EXISTS promised_at DATETIME NULL DEFAULT NULL AFTER delivery_otp,
    ADD COLUMN IF NOT EXISTS attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER promised_at,
    ADD COLUMN IF NOT EXISTS max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER attempt_count,
    ADD COLUMN IF NOT EXISTS is_return TINYINT(1) NOT NULL DEFAULT 0 AFTER max_attempts;

-- Allow a terminal "returned" status (RTO).
ALTER TABLE parcels
    MODIFY COLUMN status ENUM('pending','assigned','dispatched','in_transit','delivered','failed','cancelled','returned')
    NOT NULL DEFAULT 'pending';

-- Deliveries: snapshot of COD and link to a settlement batch.
ALTER TABLE deliveries
    ADD COLUMN IF NOT EXISTS cod_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER delivery_status,
    ADD COLUMN IF NOT EXISTS cod_collected TINYINT(1) NOT NULL DEFAULT 0 AFTER cod_amount,
    ADD COLUMN IF NOT EXISTS settlement_id INT UNSIGNED NULL DEFAULT NULL AFTER cod_collected;

-- Driver end-of-day COD cash reconciliation.
CREATE TABLE IF NOT EXISTS settlements (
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
