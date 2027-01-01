-- Group 1 Tour Management System
-- Target: MySQL 8.0.16 or later. Select an empty database before importing.
-- No credentials or database-creation privileges are required by this file.
-- All application timestamps are stored in UTC.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(160) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'tour_guide', 'customer') NOT NULL DEFAULT 'customer',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT chk_users_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE guide_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    professional_details TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_guide_profiles_user (user_id),
    CONSTRAINT fk_guide_profiles_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE places (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(160) NOT NULL,
    city VARCHAR(120) NOT NULL,
    country VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(2048) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_places_country_city (country, city),
    KEY ix_places_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tour_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    guide_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_tour_plans_guide (guide_id),
    CONSTRAINT fk_tour_plans_guide FOREIGN KEY (guide_id) REFERENCES guide_profiles (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tour_packages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price_per_person DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    duration_minutes INT UNSIGNED NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_tour_packages_plan (plan_id),
    CONSTRAINT fk_tour_packages_plan FOREIGN KEY (plan_id) REFERENCES tour_plans (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_tour_packages_price CHECK (price_per_person >= 0),
    CONSTRAINT chk_tour_packages_duration CHECK (duration_minutes > 0),
    CONSTRAINT chk_tour_packages_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE package_places (
    package_id BIGINT UNSIGNED NOT NULL,
    place_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (package_id, place_id),
    KEY ix_package_places_place (place_id),
    CONSTRAINT fk_package_places_package FOREIGN KEY (package_id) REFERENCES tour_packages (id)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_package_places_place FOREIGN KEY (place_id) REFERENCES places (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tour_schedules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    package_id BIGINT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    departure_info VARCHAR(255) NOT NULL,
    return_info VARCHAR(255) NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    status ENUM('open', 'closed', 'cancelled') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_tour_schedules_package_start (package_id, starts_at),
    KEY ix_tour_schedules_status_start (status, starts_at),
    CONSTRAINT fk_tour_schedules_package FOREIGN KEY (package_id) REFERENCES tour_packages (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_tour_schedules_dates CHECK (ends_at > starts_at),
    CONSTRAINT chk_tour_schedules_capacity CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE guide_assignments (
    schedule_id BIGINT UNSIGNED NOT NULL,
    guide_id BIGINT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (schedule_id, guide_id),
    KEY ix_guide_assignments_guide (guide_id),
    CONSTRAINT fk_guide_assignments_schedule FOREIGN KEY (schedule_id) REFERENCES tour_schedules (id)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_guide_assignments_guide FOREIGN KEY (guide_id) REFERENCES guide_profiles (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    schedule_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending', 'confirmed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    price_per_person DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bookings_user_schedule (user_id, schedule_id),
    KEY ix_bookings_schedule_status (schedule_id, status),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_bookings_schedule FOREIGN KEY (schedule_id) REFERENCES tour_schedules (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_bookings_price CHECK (price_per_person >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE participants (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_participants_booking (booking_id),
    CONSTRAINT fk_participants_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enforce the guide role in both directions. Lock the user row so profile
-- creation and role changes cannot race.
DELIMITER $$

CREATE TRIGGER trg_guide_profiles_role_insert
BEFORE INSERT ON guide_profiles
FOR EACH ROW
BEGIN
    DECLARE user_role VARCHAR(20) DEFAULT NULL;
    SELECT role INTO user_role FROM users WHERE id = NEW.user_id FOR UPDATE;
    IF user_role IS NULL OR user_role <> 'tour_guide' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Guide profile requires a tour_guide user';
    END IF;
END$$

CREATE TRIGGER trg_guide_profiles_role_update
BEFORE UPDATE ON guide_profiles
FOR EACH ROW
BEGIN
    DECLARE user_role VARCHAR(20) DEFAULT NULL;
    SELECT role INTO user_role FROM users WHERE id = NEW.user_id FOR UPDATE;
    IF user_role IS NULL OR user_role <> 'tour_guide' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Guide profile requires a tour_guide user';
    END IF;
END$$

CREATE TRIGGER trg_users_guide_role_update
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    DECLARE profile_id BIGINT UNSIGNED DEFAULT NULL;
    IF OLD.role = 'tour_guide' AND NEW.role <> 'tour_guide' THEN
        SELECT id INTO profile_id FROM guide_profiles WHERE user_id = OLD.id FOR UPDATE;
        IF profile_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Remove the guide profile before changing the role';
        END IF;
    END IF;
END$$

DELIMITER ;
