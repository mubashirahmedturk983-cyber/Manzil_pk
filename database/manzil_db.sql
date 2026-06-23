-- ============================================================
-- DATABASE: manzil_pk
-- PROJECT: Manzil.pk - Smart Real Estate System
-- STUDENT: Haider Ali (23-SE-076)
-- ============================================================

CREATE DATABASE IF NOT EXISTS manzil_pk;
USE manzil_pk;

-- ============================================================
-- TABLE 1: users
-- ============================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('buyer', 'seller', 'admin', 'society_manager') NOT NULL DEFAULT 'buyer',
    phone VARCHAR(20),
    cnic VARCHAR(15),
    address TEXT,
    profile_image VARCHAR(255),
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- ============================================================
-- TABLE 2: societies
-- ============================================================
CREATE TABLE societies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    city VARCHAR(50) NOT NULL,
    manager_id INT,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    area_score DECIMAL(5,2) DEFAULT 0.00,
    description TEXT,
    logo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_city (city),
    INDEX idx_status (approval_status)
);

-- ============================================================
-- TABLE 3: properties
-- ============================================================
CREATE TABLE properties (
    id INT PRIMARY KEY AUTO_INCREMENT,
    seller_id INT NOT NULL,
    society_id INT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    property_type ENUM('house', 'flat', 'commercial', 'agricultural') NOT NULL,
    subtype VARCHAR(50),
    category ENUM('residential', 'commercial', 'agricultural') NOT NULL,
    transaction_type ENUM('buy', 'sell', 'rent') NOT NULL,
    status ENUM('new', 'under_construction', 'used') DEFAULT 'new',
    location VARCHAR(255) NOT NULL,
    city VARCHAR(50) NOT NULL,
    sector VARCHAR(50),
    street_address TEXT,
    size_marla DECIMAL(10,2) NOT NULL,
    bedrooms INT DEFAULT 0,
    bathrooms INT DEFAULT 0,
    price DECIMAL(15,2) NOT NULL,
    demand_price DECIMAL(15,2),
    estimated_price DECIMAL(15,2),
    currency VARCHAR(10) DEFAULT 'PKR',
    approval_status ENUM('pending', 'society_approved', 'admin_approved', 'rejected') DEFAULT 'pending',
    is_featured BOOLEAN DEFAULT FALSE,
    is_verified BOOLEAN DEFAULT FALSE,
    views_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id),
    FOREIGN KEY (society_id) REFERENCES societies(id) ON DELETE SET NULL,
    INDEX idx_seller (seller_id),
    INDEX idx_society (society_id),
    INDEX idx_type (property_type),
    INDEX idx_transaction (transaction_type),
    INDEX idx_city (city),
    INDEX idx_approval (approval_status),
    INDEX idx_price (price)
);

-- ============================================================
-- TABLE 4: property_images
-- ============================================================
CREATE TABLE property_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    caption VARCHAR(200),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    INDEX idx_property (property_id)
);

-- ============================================================
-- TABLE 5: transactions
-- ============================================================
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    transaction_type ENUM('buy', 'rent') NOT NULL,
    step_status INT DEFAULT 1,
    total_steps INT DEFAULT 8,
    payment_status ENUM('pending', 'partial', 'completed') DEFAULT 'pending',
    total_amount DECIMAL(15,2) NOT NULL,
    token_amount DECIMAL(15,2),
    down_payment DECIMAL(15,2),
    remaining_amount DECIMAL(15,2),
    agreement_signed BOOLEAN DEFAULT FALSE,
    possession_transferred BOOLEAN DEFAULT FALSE,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id),
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (seller_id) REFERENCES users(id),
    INDEX idx_property (property_id),
    INDEX idx_buyer (buyer_id),
    INDEX idx_seller (seller_id),
    INDEX idx_status (step_status)
);

-- ============================================================
-- TABLE 6: bids
-- ============================================================
CREATE TABLE bids (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    user_id INT NOT NULL,
    bid_amount DECIMAL(15,2) NOT NULL,
    bid_status ENUM('active', 'won', 'lost', 'cancelled') DEFAULT 'active',
    bid_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_property (property_id),
    INDEX idx_user (user_id),
    INDEX idx_status (bid_status)
);

-- ============================================================
-- TABLE 7: negotiations
-- ============================================================
CREATE TABLE negotiations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    message TEXT,
    offer_price DECIMAL(15,2),
    sender_role ENUM('buyer', 'seller') NOT NULL,
    negotiation_status ENUM('ongoing', 'accepted', 'rejected', 'expired') DEFAULT 'ongoing',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id),
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (seller_id) REFERENCES users(id),
    INDEX idx_property (property_id),
    INDEX idx_buyer (buyer_id),
    INDEX idx_seller (seller_id)
);

-- ============================================================
-- TABLE 8: price_estimates
-- ============================================================
CREATE TABLE price_estimates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    estimated_price DECIMAL(15,2) NOT NULL,
    comparison_low DECIMAL(15,2),
    comparison_high DECIMAL(15,2),
    confidence_score DECIMAL(5,2) DEFAULT 0.00,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    INDEX idx_property (property_id)
);

-- ============================================================
-- TABLE 9: investment_returns
-- ============================================================
CREATE TABLE investment_returns (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    predicted_3yr DECIMAL(15,2),
    predicted_5yr DECIMAL(15,2),
    rental_monthly DECIMAL(15,2),
    roi_percentage DECIMAL(5,2),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    INDEX idx_property (property_id)
);

-- ============================================================
-- TABLE 10: area_scores
-- ============================================================
CREATE TABLE area_scores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    city VARCHAR(50) NOT NULL,
    zone_name VARCHAR(100) NOT NULL,
    safety_score DECIMAL(5,2) DEFAULT 0.00,
    facilities_score DECIMAL(5,2) DEFAULT 0.00,
    investment_score DECIMAL(5,2) DEFAULT 0.00,
    infrastructure_score DECIMAL(5,2) DEFAULT 0.00,
    maintenance_score DECIMAL(5,2) DEFAULT 0.00,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_city_zone (city, zone_name),
    UNIQUE KEY unique_city_zone (city, zone_name)
);

-- ============================================================
-- TABLE 11: scam_flags
-- ============================================================
CREATE TABLE scam_flags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    flagged_by INT NOT NULL,
    flag_reason VARCHAR(255) NOT NULL,
    description TEXT,
    flag_status ENUM('pending', 'investigating', 'resolved', 'dismissed') DEFAULT 'pending',
    resolved_by INT,
    resolution_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (flagged_by) REFERENCES users(id),
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_property (property_id),
    INDEX idx_status (flag_status)
);

-- ============================================================
-- TABLE 12: property_visits
-- ============================================================
CREATE TABLE property_visits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    buyer_id INT NOT NULL,
    visit_date DATE NOT NULL,
    visit_time TIME NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled', 'rescheduled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    INDEX idx_property (property_id),
    INDEX idx_buyer (buyer_id),
    INDEX idx_date (visit_date)
);

-- ============================================================
-- TABLE 13: agreements
-- ============================================================
CREATE TABLE agreements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    agreement_text LONGTEXT NOT NULL,
    signed_buyer BOOLEAN DEFAULT FALSE,
    signed_seller BOOLEAN DEFAULT FALSE,
    signed_admin BOOLEAN DEFAULT FALSE,
    buyer_signature VARCHAR(255),
    seller_signature VARCHAR(255),
    admin_signature VARCHAR(255),
    signed_at TIMESTAMP NULL,
    expires_at DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    INDEX idx_transaction (transaction_id)
);

-- ============================================================
-- TABLE 14: payments
-- ============================================================
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_type ENUM('token', 'down_payment', 'monthly_rent', 'full_payment', 'security_deposit') NOT NULL,
    payment_method ENUM('bank_transfer', 'cash', 'easypaisa', 'jazzcash', 'simulated') DEFAULT 'simulated',
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    receipt_no VARCHAR(50) UNIQUE,
    transaction_reference VARCHAR(100),
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    notes TEXT,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    INDEX idx_transaction (transaction_id),
    INDEX idx_status (payment_status),
    INDEX idx_receipt (receipt_no)
);

-- ============================================================
-- TABLE 15: mood_tags
-- ============================================================
CREATE TABLE mood_tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    mood_type ENUM('peaceful', 'luxury', 'investment', 'budget', 'family', 'modern') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    INDEX idx_property (property_id),
    UNIQUE KEY unique_property_mood (property_id, mood_type)
);

-- ============================================================
-- TABLE 16: notifications
-- ============================================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    link VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read)
);

-- ============================================================
-- TABLE 17: admin_logs
-- ============================================================
CREATE TABLE admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_table VARCHAR(50),
    target_id INT,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id),
    INDEX idx_admin (admin_id),
    INDEX idx_action (action),
    INDEX idx_target (target_table, target_id)
);

-- ============================================================
-- TABLE 18: reviews
-- ============================================================
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    property_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    transaction_id INT,
    is_verified_purchase BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    INDEX idx_property (property_id),
    INDEX idx_user (user_id),
    INDEX idx_rating (rating)
);

-- ============================================================
-- TABLE 19: wishlist
-- ============================================================
CREATE TABLE wishlist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, property_id),
    INDEX idx_user (user_id)
);

-- ============================================================
-- TABLE 20: sessions
-- ============================================================
CREATE TABLE sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user (user_id),
    INDEX idx_expires (expires_at)
);

-- ============================================================
-- SAMPLE DATA - Default Admin User
-- ============================================================

-- Admin account with password '123456789'
INSERT INTO users (fullname, email, password_hash, role, phone, cnic, status, email_verified, created_at) VALUES
('Admin Manzil', 'admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '03001234567', '12345-1234567-1', 'active', TRUE, NOW());

-- Default Society Manager (password: society123)
INSERT INTO users (fullname, email, password_hash, role, phone, cnic, status, email_verified, created_at) VALUES
('Society Manager', 'manager@manzil.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'society_manager', '03001234568', '12345-1234567-2', 'active', TRUE, NOW());

-- Default Buyer (password: buyer123)
INSERT INTO users (fullname, email, password_hash, role, phone, cnic, status, email_verified) VALUES
('Ali Buyer', 'buyer@manzil.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'buyer', '03001234569', '12345-1234567-3', 'active', TRUE);

-- Default Seller (password: seller123)
INSERT INTO users (fullname, email, password_hash, role, phone, cnic, status, email_verified) VALUES
('Sara Seller', 'seller@manzil.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller', '03001234570', '12345-1234567-4', 'active', TRUE);

-- ============================================================
-- SAMPLE DATA - Societies
-- ============================================================
INSERT INTO societies (name, location, city, manager_id, approval_status, area_score, description) VALUES
('Bahria Town', 'Phase 7', 'Islamabad', 2, 'approved', 4.5, 'One of the most prestigious housing societies in Islamabad'),
('DHA Phase 5', 'Phase 5', 'Lahore', 2, 'approved', 4.2, 'Defence Housing Authority - Premium residential area'),
('Gulshan-e-Maymar', 'Gulshan-e-Maymar', 'Karachi', 2, 'approved', 3.8, 'Affordable housing society in Karachi');

-- ============================================================
-- SAMPLE DATA - Area Scores
-- ============================================================
INSERT INTO area_scores (city, zone_name, safety_score, facilities_score, investment_score, infrastructure_score, maintenance_score, updated_by) VALUES
('Islamabad', 'Bahria Town Phase 7', 4.8, 4.5, 4.7, 4.6, 4.4, 1),
('Lahore', 'DHA Phase 5', 4.3, 4.4, 4.5, 4.2, 4.1, 1),
('Karachi', 'Gulshan-e-Maymar', 3.5, 3.8, 4.0, 3.6, 3.4, 1),
('Islamabad', 'F-6', 4.9, 4.8, 4.9, 4.7, 4.6, 1),
('Lahore', 'Gulberg', 4.0, 4.5, 4.3, 4.0, 3.8, 1);

-- ============================================================
-- SAMPLE DATA - Properties
-- ============================================================
INSERT INTO properties (seller_id, society_id, title, description, property_type, subtype, category, transaction_type, status, location, city, sector, size_marla, bedrooms, bathrooms, price, demand_price, estimated_price, approval_status, is_featured, is_verified) VALUES
(4, 1, 'Luxury 10 Marla House in Bahria Town', 'Beautiful 10 marla house with modern amenities, 4 bedrooms, and a spacious lawn.', 'house', 'double_storey', 'residential', 'sell', 'new', 'Bahria Town Phase 7', 'Islamabad', 'G-11', 10.00, 4, 3, 45000000, 45000000, 43500000, 'admin_approved', TRUE, TRUE),
(4, 2, '5 Marla Flat in DHA Lahore', 'Modern 5 marla flat with 2 bedrooms and 2 bathrooms. Prime location in DHA Phase 5.', 'flat', '2-bed', 'residential', 'rent', 'new', 'DHA Phase 5', 'Lahore', 'H-Block', 5.00, 2, 2, 12000000, 12000000, 11500000, 'admin_approved', FALSE, TRUE),
(4, 3, 'Commercial Shop in Gulshan-e-Maymar', 'Prime location commercial shop on ground floor. Perfect for retail business.', 'commercial', 'ground_floor', 'commercial', 'buy', 'used', 'Gulshan-e-Maymar', 'Karachi', 'Main Road', 8.00, 0, 0, 25000000, 25000000, 24000000, 'admin_approved', FALSE, TRUE);

-- ============================================================
-- SAMPLE DATA - Property Images
-- ============================================================
INSERT INTO property_images (property_id, image_path, is_primary) VALUES
(1, 'uploads/properties/property_1_main.jpg', TRUE),
(1, 'uploads/properties/property_1_1.jpg', FALSE),
(1, 'uploads/properties/property_1_2.jpg', FALSE),
(2, 'uploads/properties/property_2_main.jpg', TRUE),
(3, 'uploads/properties/property_3_main.jpg', TRUE);

-- ============================================================
-- SAMPLE DATA - Price Estimates
-- ============================================================
INSERT INTO price_estimates (property_id, estimated_price, comparison_low, comparison_high, confidence_score) VALUES
(1, 43500000, 42000000, 46000000, 4.5),
(2, 11500000, 11000000, 12500000, 4.3),
(3, 24000000, 23000000, 25500000, 4.1);

-- ============================================================
-- SAMPLE DATA - Investment Returns
-- ============================================================
INSERT INTO investment_returns (property_id, predicted_3yr, predicted_5yr, rental_monthly, roi_percentage) VALUES
(1, 52000000, 62000000, 85000, 8.5),
(2, 14000000, 16500000, 40000, 7.2),
(3, 29000000, 34000000, 100000, 9.0);

-- ============================================================
-- SAMPLE DATA - Mood Tags
-- ============================================================
INSERT INTO mood_tags (property_id, mood_type) VALUES
(1, 'luxury'),
(1, 'family'),
(2, 'investment'),
(2, 'modern'),
(3, 'investment');

-- ============================================================
-- VIEWS FOR EASY REPORTING
-- ============================================================

-- View: Active Properties with Details
CREATE VIEW v_active_properties AS
SELECT 
    p.id,
    p.title,
    p.property_type,
    p.transaction_type,
    p.price,
    p.city,
    p.sector,
    p.size_marla,
    p.status,
    u.fullname AS seller_name,
    u.email AS seller_email,
    s.name AS society_name,
    pe.estimated_price,
    ascores.safety_score,
    ascores.facilities_score
FROM properties p
LEFT JOIN users u ON p.seller_id = u.id
LEFT JOIN societies s ON p.society_id = s.id
LEFT JOIN price_estimates pe ON p.id = pe.property_id
LEFT JOIN area_scores ascores ON p.city = ascores.city
WHERE p.approval_status = 'admin_approved'
AND p.status != 'sold';

-- View: Transaction Summary
CREATE VIEW v_transaction_summary AS
SELECT 
    t.id,
    t.transaction_type,
    p.title AS property_title,
    buyer.fullname AS buyer_name,
    seller.fullname AS seller_name,
    t.total_amount,
    t.step_status,
    t.total_steps,
    t.payment_status,
    t.started_at,
    t.completed_at
FROM transactions t
JOIN properties p ON t.property_id = p.id
JOIN users buyer ON t.buyer_id = buyer.id
JOIN users seller ON t.seller_id = seller.id;

-- View: Scam Flag Summary
CREATE VIEW v_scam_summary AS
SELECT 
    sf.id,
    p.title AS property_title,
    u.fullname AS flagged_by_name,
    sf.flag_reason,
    sf.flag_status,
    sf.created_at,
    resolved.fullname AS resolved_by_name,
    sf.resolved_at
FROM scam_flags sf
JOIN properties p ON sf.property_id = p.id
JOIN users u ON sf.flagged_by = u.id
LEFT JOIN users resolved ON sf.resolved_by = resolved.id;

-- ============================================================
-- TRIGGERS FOR AUDIT AND AUTOMATION
-- ============================================================

-- Trigger: Auto-set estimated price when property is added
DELIMITER //
CREATE TRIGGER trg_auto_price_estimate
AFTER INSERT ON properties
FOR EACH ROW
BEGIN
    -- Simple rule-based price estimation
    DECLARE base_price DECIMAL(15,2);
    SET base_price = NEW.price * 0.95; -- 5% lower than demand as estimate
    
    INSERT INTO price_estimates (property_id, estimated_price, comparison_low, comparison_high, confidence_score)
    VALUES (NEW.id, base_price, base_price * 0.90, base_price * 1.10, 4.0);
END//
DELIMITER ;

-- Trigger: Auto-create transaction when property is sold
DELIMITER //
CREATE TRIGGER trg_auto_transaction
AFTER UPDATE ON properties
FOR EACH ROW
BEGIN
    IF NEW.status = 'sold' AND OLD.status != 'sold' THEN
        -- Logic for transaction creation can be added here
        -- This will be handled by application logic
        SIGNAL SQLSTATE '01000' SET MESSAGE_TEXT = 'Property marked as sold';
    END IF;
END//
DELIMITER ;

-- ============================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================

-- Additional indexes for common queries
CREATE INDEX idx_properties_price_city ON properties(price, city);
CREATE INDEX idx_properties_transaction_city ON properties(transaction_type, city);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);
CREATE INDEX idx_transactions_status_date ON transactions(step_status, started_at);

-- ============================================================
-- STORED PROCEDURES
-- ============================================================

-- Procedure: Get properties by user's mood preference
DELIMITER //
CREATE PROCEDURE sp_get_properties_by_mood(IN mood VARCHAR(20))
BEGIN
    SELECT 
        p.*,
        pe.estimated_price,
        ascores.safety_score,
        GROUP_CONCAT(DISTINCT mt.mood_type) AS moods
    FROM properties p
    LEFT JOIN price_estimates pe ON p.id = pe.property_id
    LEFT JOIN area_scores ascores ON p.city = ascores.city
    LEFT JOIN mood_tags mt ON p.id = mt.property_id
    WHERE p.approval_status = 'admin_approved'
    AND mt.mood_type = mood
    GROUP BY p.id
    ORDER BY p.created_at DESC;
END//
DELIMITER ;

-- Procedure: Get seller analytics
DELIMITER //
CREATE PROCEDURE sp_seller_analytics(IN seller_id INT)
BEGIN
    SELECT 
        COUNT(DISTINCT p.id) AS total_listings,
        COUNT(DISTINCT t.id) AS total_transactions,
        SUM(CASE WHEN t.payment_status = 'completed' THEN t.total_amount ELSE 0 END) AS total_revenue,
        AVG(r.rating) AS avg_rating
    FROM properties p
    LEFT JOIN transactions t ON p.id = t.property_id
    LEFT JOIN reviews r ON p.id = r.property_id
    WHERE p.seller_id = seller_id;
END//
DELIMITER ;

-- ============================================================
-- FINAL STATUS CHECK
-- ============================================================
SELECT 'Database manzil_pk created successfully!' AS status;
SELECT COUNT(*) AS total_tables FROM information_schema.tables WHERE table_schema = 'manzil_pk';
SELECT 'Total Users:' AS info, COUNT(*) AS count FROM users;
SELECT 'Total Properties:' AS info, COUNT(*) AS count FROM properties;
SELECT 'Total Societies:' AS info, COUNT(*) AS count FROM societies;

-- ============================================================
-- END OF SCHEMA
-- ============================================================