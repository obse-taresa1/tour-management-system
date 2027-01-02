-- Apply once to the existing tour_management schema after a verified backup.
-- Existing guides become pending and retain their profiles and assignments.
-- MySQL 8.0.16+ / 8.4. DDL commits implicitly.
ALTER TABLE guide_profiles
    ADD COLUMN phone_number VARCHAR(40) NULL,
    ADD COLUMN address VARCHAR(500) NULL,
    ADD COLUMN qualifications VARCHAR(2000) NULL,
    ADD COLUMN experience_years SMALLINT UNSIGNED NULL,
    ADD COLUMN languages_spoken VARCHAR(1000) NULL,
    ADD COLUMN verification_status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    ADD COLUMN admin_remarks VARCHAR(2000) NULL,
    ADD COLUMN reviewed_by BIGINT UNSIGNED NULL,
    ADD COLUMN reviewed_at DATETIME NULL,
    ADD KEY ix_guide_profiles_status (verification_status, id),
    ADD KEY ix_guide_profiles_reviewer (reviewed_by),
    ADD CONSTRAINT fk_guide_profiles_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT chk_guide_experience CHECK (experience_years IS NULL OR experience_years <= 80),
    ADD CONSTRAINT chk_guide_approved CHECK (verification_status <> 'approved' OR
        (phone_number IS NOT NULL AND address IS NOT NULL AND qualifications IS NOT NULL
         AND experience_years IS NOT NULL AND languages_spoken IS NOT NULL
         AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL));

CREATE TABLE guide_review_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    guide_id BIGINT UNSIGNED NOT NULL,
    actor_user_id BIGINT UNSIGNED NOT NULL,
    previous_status ENUM('pending','approved','rejected','suspended') NOT NULL,
    new_status ENUM('pending','approved','rejected','suspended') NOT NULL,
    remarks VARCHAR(2000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_guide_review_events_guide (guide_id, id),
    KEY ix_guide_review_events_actor (actor_user_id),
    CONSTRAINT fk_guide_review_events_guide FOREIGN KEY (guide_id) REFERENCES guide_profiles(id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_guide_review_events_actor FOREIGN KEY (actor_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
