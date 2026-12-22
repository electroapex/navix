-- NAVIX demo seed data. All demo accounts use the password: password123
USE routewise_db;
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO users (id, full_name, email, phone, address, password_hash, role, account_status) VALUES
(1, 'Ayesha Malik', 'admin@navix.test', '0300-1110001', 'Navix HQ, Gulberg', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'admin', 'active'),
(2, 'Bilal Ahmed', 'dispatcher@navix.test', '0300-1110002', 'Navix Central Depot', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'dispatcher', 'active'),
(3, 'Hamza Raza', 'dispatcher2@navix.test', '0300-1110003', 'Navix Central Depot', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'dispatcher', 'active'),
(4, 'Usman Tariq', 'driver@navix.test', '0301-2220001', 'Township, Lahore', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'driver', 'active'),
(5, 'Imran Khalid', 'driver2@navix.test', '0301-2220002', 'Model Town, Lahore', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'driver', 'active'),
(6, 'Zeeshan Ali', 'driver3@navix.test', '0301-2220003', 'Johar Town, Lahore', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'driver', 'active'),
(7, 'Sara Javed', 'customer@navix.test', '0302-3330001', 'House 12, Block C, Gulberg III', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'customer', 'active'),
(8, 'Ali Hassan', 'customer2@navix.test', '0302-3330002', '45-B Johar Town', '$2y$10$xDTal.kqblUhE0kL1Ui9fu78fsQpXA9HZjkP9WTBChN9bjpce8sn2', 'customer', 'active');

INSERT INTO drivers (id, user_id, license_number, availability, capacity, last_latitude, last_longitude) VALUES
(1, 4, 'LHR-DL-44021', 'available', 25, 31.4697, 74.3390),
(2, 5, 'LHR-DL-55210', 'available', 20, 31.4697, 74.3390),
(3, 6, 'LHR-DL-61877', 'available', 15, 31.4697, 74.3390);

INSERT INTO vehicles (id, vehicle_number, vehicle_type, capacity, status) VALUES
(1, 'LEA-4512', 'Van', 25, 'available'),
(2, 'LEB-7781', 'Mini Truck', 40, 'available'),
(3, 'LEC-1290', 'Motorbike', 8, 'available'),
(4, 'LED-3304', 'Van', 25, 'maintenance');

INSERT INTO hubs (id, code, name, area, latitude, longitude, is_depot) VALUES
(1, 'DEP', 'Navix Central Depot', 'Kot Lakhpat', 31.4697, 74.339, 1),
(2, 'MAL', 'Mall Road Hub', 'Mall Road', 31.558, 74.335, 0),
(3, 'ANK', 'Anarkali Point', 'Anarkali', 31.566, 74.311, 0),
(4, 'DAT', 'Data Darbar Junction', 'Bhati Gate', 31.579, 74.305, 0),
(5, 'SHD', 'Shahdara Gateway', 'Shahdara', 31.615, 74.288, 0),
(6, 'BBG', 'Badami Bagh Terminal', 'Badami Bagh', 31.59, 74.325, 0),
(7, 'SHL', 'Shalimar Gardens Hub', 'Shalimar', 31.585, 74.382, 0),
(8, 'MGP', 'Mughalpura Junction', 'Mughalpura', 31.57, 74.37, 0),
(9, 'CNT', 'Cantt Hub', 'Lahore Cantt', 31.52, 74.38, 0),
(10, 'DHA', 'DHA Phase 5 Hub', 'DHA', 31.465, 74.405, 0),
(11, 'APT', 'Airport Cargo Point', 'Allama Iqbal Airport', 31.521, 74.403, 0),
(12, 'GUL', 'Gulberg Hub', 'Gulberg III', 31.516, 74.344, 0),
(13, 'MDT', 'Model Town Hub', 'Model Town', 31.483, 74.326, 0),
(14, 'GDT', 'Garden Town Point', 'Garden Town', 31.502, 74.32, 0),
(15, 'JHT', 'Johar Town Hub', 'Johar Town', 31.469, 74.272, 0),
(16, 'TWN', 'Township Point', 'Township', 31.45, 74.305, 0),
(17, 'FST', 'Faisal Town Point', 'Faisal Town', 31.48, 74.3, 0),
(18, 'IQT', 'Iqbal Town Hub', 'Allama Iqbal Town', 31.514, 74.285, 0),
(19, 'SMN', 'Samanabad Point', 'Samanabad', 31.536, 74.3, 0),
(20, 'TNB', 'Thokar Niaz Baig', 'Thokar', 31.472, 74.238, 0),
(21, 'BHR', 'Bahria Town Hub', 'Bahria Town', 31.37, 74.185, 0),
(22, 'RWR', 'Raiwind Road Point', 'Raiwind Road', 31.43, 74.26, 0),
(23, 'VAL', 'Valencia Point', 'Valencia Town', 31.405, 74.255, 0),
(24, 'KLM', 'Kalma Chowk', 'Ferozepur Road', 31.504, 74.331, 0),
(25, 'WLT', 'Walton Point', 'Walton', 31.49, 74.36, 0);

INSERT INTO hub_edges (from_hub_id, to_hub_id, distance_km, speed_kmh, traffic_level) VALUES
(1, 13, 2.5, 45, 'low'),
(1, 16, 5.07, 32, 'medium'),
(1, 25, 3.91, 32, 'medium'),
(1, 10, 8.17, 45, 'low'),
(13, 14, 2.84, 32, 'medium'),
(13, 17, 3.23, 45, 'low'),
(13, 24, 3.1, 20, 'high'),
(13, 25, 4.31, 32, 'medium'),
(14, 24, 1.39, 20, 'high'),
(14, 18, 4.65, 32, 'medium'),
(14, 17, 4.02, 45, 'low'),
(24, 12, 2.36, 20, 'high'),
(24, 2, 7.82, 20, 'high'),
(24, 19, 6, 32, 'medium'),
(12, 2, 6.17, 20, 'high'),
(12, 9, 4.47, 32, 'medium'),
(12, 25, 4.24, 32, 'medium'),
(9, 11, 2.84, 45, 'low'),
(9, 8, 7.33, 32, 'medium'),
(9, 10, 8.53, 45, 'low'),
(9, 25, 4.99, 45, 'low'),
(10, 11, 8.1, 45, 'low'),
(11, 7, 9.61, 32, 'medium'),
(8, 7, 2.62, 32, 'medium'),
(8, 2, 4.65, 20, 'high'),
(8, 6, 6.25, 20, 'high'),
(2, 3, 3.17, 20, 'high'),
(2, 6, 4.79, 32, 'medium'),
(3, 4, 2.02, 20, 'high'),
(3, 19, 4.54, 32, 'medium'),
(4, 5, 5.61, 32, 'medium'),
(4, 6, 2.93, 20, 'high'),
(6, 5, 5.81, 32, 'medium'),
(19, 18, 3.68, 32, 'medium'),
(19, 4, 6.25, 32, 'medium'),
(18, 15, 6.7, 32, 'medium'),
(18, 17, 5.25, 45, 'low'),
(15, 17, 3.8, 45, 'low'),
(15, 20, 4.21, 32, 'medium'),
(15, 22, 5.83, 45, 'low'),
(15, 16, 4.91, 32, 'medium'),
(16, 17, 4.38, 45, 'low'),
(16, 22, 6.26, 32, 'medium'),
(20, 21, 16.13, 45, 'low'),
(20, 22, 6.65, 32, 'medium'),
(22, 23, 3.67, 45, 'low'),
(23, 21, 10.01, 45, 'low');

INSERT INTO parcels (id, tracking_number, customer_id, sender_name, sender_phone, sender_address, pickup_hub_id, receiver_name, receiver_phone, receiver_address, delivery_hub_id, package_type, weight, priority, shipping_cost, status, delivered_at, created_at) VALUES
(1, 'NVX261120C4CA4238', 7, 'Sara Javed', '0302-3330001', 'House 12, Block C, Gulberg III', 12, 'Ahmed Traders', '0333-4445501', 'Shop 4, Liberty Market', 12, 'small_box', 2.5, 'normal', 338, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(2, 'NVX261121C81E728D', 7, 'Sara Javed', '0302-3330001', 'House 12, Block C, Gulberg III', 12, 'Nadia Rehman', '0333-4445502', '22 Mall Road, near GPO', 2, 'document', 0.4, 'urgent', 494, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(3, 'NVX261122ECCBC87E', 8, 'Ali Hassan', '0302-3330001', '45-B Johar Town', 15, 'Kashif Iqbal', '0333-4445503', 'Plot 9, Sector C, Bahria Town', 21, 'medium_box', 6, 'high', 780, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(4, 'NVX261123A87FF679', 8, 'Ali Hassan', '0302-3330001', '45-B Johar Town', 15, 'Fatima Noor', '0333-4445504', 'Street 3, Shadman near Samanabad', 19, 'small_box', 1.8, 'normal', 313, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(5, 'NVX261124E4DA3B7F', 7, 'Sara Javed', '0302-3330001', 'House 12, Block C, Gulberg III', 12, 'Omar Farooq', '0333-4445505', 'Hangar Road, Cargo Complex', 11, 'large_box', 14, 'normal', 1240, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(6, 'NVX2611251679091C', 8, 'Ali Hassan', '0302-3330001', '45-B Johar Town', 15, 'Hina Shah', '0333-4445506', 'Y Block, DHA Phase 5', 10, 'fragile', 3.2, 'high', 782, 'pending', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(7, 'NVX2611268F14E45F', 7, 'Sara Javed', '0302-3330001', 'House 12, Block C, Gulberg III', 12, 'Rizwan Butt', '0333-4445507', 'Main Boulevard, Shalimar', 7, 'small_box', 2, 'normal', 320, 'delivered', DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY)),
(8, 'NVX261127C9F0F895', 8, 'Ali Hassan', '0302-3330001', '45-B Johar Town', 15, 'Saima Akhtar', '0333-4445508', 'Canal View, Valencia', 23, 'document', 0.3, 'normal', 191, 'delivered', DATE_SUB(NOW(), INTERVAL 24 DAY), DATE_SUB(NOW(), INTERVAL 25 DAY)),
(9, 'NVX26112845C48CCE', 7, 'Sara Javed', '0302-3330001', 'House 12, Block C, Gulberg III', 12, 'Tariq Mehmood', '0333-4445509', 'Ravi Road, Shahdara', 5, 'medium_box', 5.5, 'normal', 613, 'failed', NULL, DATE_SUB(NOW(), INTERVAL 40 DAY));

INSERT INTO parcel_events (parcel_id, status, description, location, event_time) VALUES
(1, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(2, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(3, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(4, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(5, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(6, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(7, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(7, 'dispatched', 'Out for delivery from Navix Central Depot.', 'Navix Central Depot', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(7, 'delivered', 'Delivered and signed for by Rizwan Butt.', 'Main Boulevard, Shalimar', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(8, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(8, 'dispatched', 'Out for delivery from Navix Central Depot.', 'Navix Central Depot', DATE_SUB(NOW(), INTERVAL 24 DAY)),
(8, 'delivered', 'Delivered and signed for by Saima Akhtar.', 'Canal View, Valencia', DATE_SUB(NOW(), INTERVAL 24 DAY)),
(9, 'pending', 'Order placed. Awaiting pickup to Navix Central Depot.', 'Customer portal', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(9, 'dispatched', 'Out for delivery from Navix Central Depot.', 'Navix Central Depot', DATE_SUB(NOW(), INTERVAL 39 DAY)),
(9, 'failed', 'Delivery attempt failed: recipient not available.', 'Ravi Road, Shahdara', DATE_SUB(NOW(), INTERVAL 39 DAY));

INSERT INTO notifications (user_id, title, message, link) VALUES
(7, 'Welcome to Navix', 'Book a parcel and follow it live on the map once it is out for delivery.', 'book.php'),
(2, 'New parcels waiting', 'Six parcels are pending and ready for route planning.', 'planning.php');

SET FOREIGN_KEY_CHECKS = 1;
