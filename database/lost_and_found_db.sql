-- Lost & Found Hub - database schema (ER diagram)
-- Database: `lost_and_found_db`
-- Import in phpMyAdmin: select the database -> Import -> choose this file.
-- Tables: users, admins, notifications, categories, locations,
--         lost_items, found_items, item_images, claims
--
-- Note: password_hash is kept for local admin login. Student login uses Clerk,
-- so users also store the linked Clerk user ID (clerk_user_id).

CREATE TABLE IF NOT EXISTS users (
    user_id        INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(120) NOT NULL,
    email          VARCHAR(190) NOT NULL UNIQUE,
    student_id     VARCHAR(60) NOT NULL DEFAULT '',
    password_hash  VARCHAR(255) NOT NULL,
    clerk_user_id  VARCHAR(64) NULL DEFAULT NULL,
    UNIQUE KEY uq_users_clerk_id (clerk_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS admins (
    admin_id      INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS notifications (
    notif_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL,
    message  TEXT NOT NULL,
    is_read  TINYINT(1) NOT NULL DEFAULT 0,
    KEY idx_notif_user (user_id),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS categories (
    category_id   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS locations (
    location_id   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS lost_items (
    lost_id     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,
    item_name   VARCHAR(150) NOT NULL,
    lost_date   DATE NOT NULL,
    status      ENUM('Open','Matched','Returned') NOT NULL DEFAULT 'Open',
    KEY idx_lost_user (user_id),
    KEY idx_lost_category (category_id),
    KEY idx_lost_location (location_id),
    CONSTRAINT fk_lost_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_lost_category FOREIGN KEY (category_id) REFERENCES categories (category_id),
    CONSTRAINT fk_lost_location FOREIGN KEY (location_id) REFERENCES locations (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS found_items (
    found_id    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,
    item_name   VARCHAR(150) NOT NULL,
    found_date  DATE NOT NULL,
    status      ENUM('Open','Matched','Returned') NOT NULL DEFAULT 'Open',
    KEY idx_found_user (user_id),
    KEY idx_found_category (category_id),
    KEY idx_found_location (location_id),
    CONSTRAINT fk_found_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_found_category FOREIGN KEY (category_id) REFERENCES categories (category_id),
    CONSTRAINT fk_found_location FOREIGN KEY (location_id) REFERENCES locations (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS item_images (
    image_id   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lost_id    INT NULL,
    found_id   INT NULL,
    image_path VARCHAR(255) NOT NULL,
    KEY idx_img_lost (lost_id),
    KEY idx_img_found (found_id),
    CONSTRAINT fk_img_lost FOREIGN KEY (lost_id) REFERENCES lost_items (lost_id) ON DELETE CASCADE,
    CONSTRAINT fk_img_found FOREIGN KEY (found_id) REFERENCES found_items (found_id) ON DELETE CASCADE,
    CONSTRAINT chk_item_images_one_parent CHECK ((lost_id IS NOT NULL AND found_id IS NULL) OR (lost_id IS NULL AND found_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS claims (
    claim_id      INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    found_id      INT NOT NULL,
    user_id       INT NOT NULL,
    admin_id      INT NULL,
    proof_details TEXT NOT NULL,
    claim_status  ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    KEY idx_claims_found (found_id),
    KEY idx_claims_user (user_id),
    KEY idx_claims_admin (admin_id),
    CONSTRAINT fk_claims_found FOREIGN KEY (found_id) REFERENCES found_items (found_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_admin FOREIGN KEY (admin_id) REFERENCES admins (admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
