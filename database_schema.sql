-- ============================================
-- WILDLIFE SANCTUARY - DATABASE SCHEMA
-- Professional version (no emojis, clear naming)
-- ============================================

-- Create database
CREATE DATABASE IF NOT EXISTS wildlife_sanctuary
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE wildlife_sanctuary;

-- ============================================
-- USERS TABLE (staff, rangers, volunteers, admins)
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('director', 'ranger', 'veterinarian', 'volunteer', 'admin') DEFAULT 'volunteer',
    profile_image_url VARCHAR(500),
    bio TEXT,
    phone VARCHAR(30),
    last_login DATETIME,
    password_reset_token VARCHAR(255),
    reset_token_expires DATETIME,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SANCTUARY RESIDENTS (animals)
-- ============================================
CREATE TABLE IF NOT EXISTS residents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    common_name VARCHAR(100) NOT NULL,
    scientific_name VARCHAR(150) UNIQUE NOT NULL,
    category ENUM('Mammal', 'Bird', 'Reptile', 'Amphibian', 'Fish', 'Invertebrate') NOT NULL,
    conservation_status ENUM('Endangered', 'Vulnerable', 'Near Threatened', 'Least Concern', 'Data Deficient') NOT NULL,
    native_habitat VARCHAR(255),
    diet_type VARCHAR(100),
    estimated_population_wild VARCHAR(100),
    description LONGTEXT,
    main_image_url VARCHAR(500),
    distribution_range VARCHAR(255),
    lifespan_years INT,
    average_weight_kg VARCHAR(50),
    conservation_actions LONGTEXT,
    added_by INT,
    last_updated_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (last_updated_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_status (conservation_status),
    INDEX idx_category (category),
    INDEX idx_created (created_at),
    FULLTEXT INDEX ft_resident_search (common_name, scientific_name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- RESIDENT RATINGS & FEEDBACK (from visitors)
-- ============================================
CREATE TABLE IF NOT EXISTS resident_ratings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resident_id INT NOT NULL,
    visitor_name VARCHAR(100) NOT NULL,
    visitor_email VARCHAR(100),
    rating TINYINT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    approved BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    
    INDEX idx_resident (resident_id),
    INDEX idx_approved (approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CONSERVATION JOURNAL (blog / news)
-- ============================================
CREATE TABLE IF NOT EXISTS conservation_journal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content LONGTEXT NOT NULL,
    author_id INT NOT NULL,
    featured_image_url VARCHAR(500),
    topic VARCHAR(100),
    is_published BOOLEAN DEFAULT TRUE,
    view_count INT DEFAULT 0,
    published_date DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_author (author_id),
    INDEX idx_published (is_published),
    INDEX idx_published_date (published_date),
    FULLTEXT INDEX ft_journal_search (title, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- JOURNAL COMMENTS
-- ============================================
CREATE TABLE IF NOT EXISTS journal_comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    journal_id INT NOT NULL,
    commenter_name VARCHAR(100) NOT NULL,
    commenter_email VARCHAR(100),
    comment_text TEXT NOT NULL,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (journal_id) REFERENCES conservation_journal(id) ON DELETE CASCADE,
    
    INDEX idx_journal (journal_id),
    INDEX idx_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CONTACT SUBMISSIONS (from public)
-- ============================================
CREATE TABLE IF NOT EXISTS contact_submissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_name VARCHAR(100) NOT NULL,
    sender_email VARCHAR(100) NOT NULL,
    phone_number VARCHAR(30),
    subject_line VARCHAR(200) NOT NULL,
    message_body LONGTEXT NOT NULL,
    wants_newsletter BOOLEAN DEFAULT FALSE,
    status ENUM('new', 'in progress', 'replied', 'archived') DEFAULT 'new',
    staff_response TEXT,
    responded_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME,
    
    FOREIGN KEY (responded_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_email (sender_email),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- NEWSLETTER SUBSCRIBERS
-- ============================================
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email_address VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    subscribed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME,
    
    INDEX idx_email (email_address),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SANCTUARY GALLERY
-- ============================================
CREATE TABLE IF NOT EXISTS sanctuary_gallery (
    id INT PRIMARY KEY AUTO_INCREMENT,
    resident_id INT NOT NULL,
    image_title VARCHAR(255),
    image_description TEXT,
    image_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    uploaded_by INT NOT NULL,
    is_approved BOOLEAN DEFAULT FALSE,
    view_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_resident (resident_id),
    INDEX idx_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CONSERVATION TIPS (public education)
-- ============================================
CREATE TABLE IF NOT EXISTS conservation_tips (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tip_title VARCHAR(255) NOT NULL,
    tip_content TEXT NOT NULL,
    tip_category VARCHAR(100),
    author_id INT NOT NULL,
    is_published BOOLEAN DEFAULT TRUE,
    view_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_category (tip_category),
    INDEX idx_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- VISITOR STATISTICS (anonymous)
-- ============================================
CREATE TABLE IF NOT EXISTS visitor_statistics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    statistics_date DATE NOT NULL,
    page_view_count INT DEFAULT 0,
    unique_visitor_count INT DEFAULT 0,
    contact_form_count INT DEFAULT 0,
    newsletter_signup_count INT DEFAULT 0,
    last_updated DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_statistics_date (statistics_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SYSTEM ACTIVITY LOG (audit trail)
-- ============================================
CREATE TABLE IF NOT EXISTS system_activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action_performed VARCHAR(255) NOT NULL,
    affected_table VARCHAR(100),
    affected_record_id INT,
    previous_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_user (user_id),
    INDEX idx_action (action_performed),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- LOGIN ATTEMPTS (brute force protection)
-- ============================================
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    was_successful BOOLEAN DEFAULT FALSE,
    
    INDEX idx_email (email),
    INDEX idx_ip (ip_address),
    INDEX idx_attempted (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- USER SESSIONS (session tracking)
-- ============================================
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_id VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_activity DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_user (user_id),
    INDEX idx_session (session_id),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- WILDLIFE SIGHTINGS (user observations)
-- ============================================
CREATE TABLE IF NOT EXISTS sightings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    resident_id INT,
    location VARCHAR(255),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    observation_date DATETIME NOT NULL,
    notes TEXT,
    image_url VARCHAR(500),
    is_verified BOOLEAN DEFAULT FALSE,
    verified_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_user (user_id),
    INDEX idx_resident (resident_id),
    INDEX idx_verified (is_verified),
    INDEX idx_date (observation_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SANCTUARY NEWS (news management)
-- ============================================
CREATE TABLE IF NOT EXISTS sanctuary_news (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT NOT NULL,
    author_id INT NOT NULL,
    category VARCHAR(100),
    is_published BOOLEAN DEFAULT TRUE,
    published_date DATETIME,
    view_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_author (author_id),
    INDEX idx_category (category),
    INDEX idx_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SITE SETTINGS (configuration)
-- ============================================
CREATE TABLE IF NOT EXISTS site_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PASSWORD RESETS
-- ============================================
CREATE TABLE IF NOT EXISTS password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    reset_token VARCHAR(255) UNIQUE NOT NULL,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_user (user_id),
    INDEX idx_token (reset_token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SAMPLE DATA (professional, no emoji)
-- ============================================

-- Insert admin / staff users (password placeholder: Sanctuary@2026)
INSERT INTO users (full_name, email, password_hash, role) VALUES 
('Elena Vasquez', 'e.vasquez@wildlifesanctuary.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'director'),
('Marcus Chen', 'm.chen@wildlifesanctuary.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ranger'),
('Sarah Okonkwo', 's.okonkwo@wildlifesanctuary.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'veterinarian'),
('David Park', 'd.park@wildlifesanctuary.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample sanctuary residents
INSERT INTO residents (common_name, scientific_name, category, conservation_status, native_habitat, diet_type, estimated_population_wild, description, added_by) VALUES
('Tiger', 'Panthera tigris', 'Mammal', 'Endangered', 'Forests of Asia', 'Carnivore', '~5,000', 'Largest wild cat species, known for its power and distinctive striped coat. Protected within sanctuary reserves.', 1),
('African Elephant', 'Loxodonta africana', 'Mammal', 'Vulnerable', 'African Savannas', 'Herbivore', '~415,000', 'Largest land animal, highly intelligent with complex social structures. Habitat loss is main threat.', 1),
('Bald Eagle', 'Haliaeetus leucocephalus', 'Bird', 'Least Concern', 'North America', 'Carnivore', '~143,000', 'Iconic bird of prey, symbol of wilderness. Conservation efforts have aided recovery.', 2),
('Gaur', 'Bos gaurus', 'Mammal', 'Vulnerable', 'Asian Grasslands', 'Herbivore', '~21,000', 'Largest bovine, wild populations protected in sanctuary zones.', 1),
('Leopard', 'Panthera pardus', 'Mammal', 'Vulnerable', 'Forests and Savannas', 'Carnivore', 'Unknown', 'Elusive and adaptable big cat, monitored via camera traps in sanctuary.', 2),
('Hornbill', 'Buceros bicornis', 'Bird', 'Near Threatened', 'Tropical Forests', 'Omnivore', '~13,000', 'Known for large bill and nesting habits; depends on old-growth trees.', 3);

-- Insert sample newsletter subscribers
INSERT INTO newsletter_subscribers (email_address, full_name, is_verified) VALUES 
('nature.lover@example.com', 'Alex Rivera', TRUE),
('friendsofwildlife@example.com', 'Maya Singh', TRUE),
('sanc.visitor@example.com', 'Tom O''Connor', TRUE);

-- Insert sample conservation tips
INSERT INTO conservation_tips (tip_title, tip_content, tip_category, author_id) VALUES
('Reduce single-use plastic', 'Plastic waste endangers wildlife. Use reusable bags and bottles when visiting sanctuary.', 'daily action', 1),
('Support wildlife corridors', 'Advocate for connected habitats that allow animals to migrate safely.', 'advocacy', 2),
('Choose sustainable products', 'Look for certifications like Rainforest Alliance or FSC to avoid habitat destruction.', 'consumer choices', 3);

-- Insert sample journal entries
INSERT INTO conservation_journal (title, slug, content, author_id, topic, is_published, published_date) VALUES
('New wetland restoration project', 'wetland-restoration-2026', 'Sanctuary expands wetland area to support migratory birds and reptiles...', 1, 'habitat', TRUE, NOW()),
('Leopard cubs spotted on camera', 'leopard-cubs-camera-2026', 'Trail cameras captured first images of two leopard cubs in the northern sector...', 2, 'wildlife update', TRUE, NOW());

-- ============================================
-- ADDITIONAL INDEXES FOR PERFORMANCE
-- ============================================
ALTER TABLE users ADD INDEX idx_email_role (email, role);
ALTER TABLE residents ADD INDEX idx_status_category (conservation_status, category);
ALTER TABLE conservation_journal ADD INDEX idx_published_created (is_published, created_at);
ALTER TABLE contact_submissions ADD INDEX idx_email_status (sender_email, status);

-- ============================================
-- DATABASE SETUP COMPLETE
-- ============================================
-- The wildlife_sanctuary database is now ready.
-- (All table and column names are professional, no emojis used.)