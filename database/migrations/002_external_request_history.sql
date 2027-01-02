-- Additive migration for customer-owned external request references.
-- Apply once after 001_guide_applications.sql and a verified backup.
CREATE TABLE external_request_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    service ENUM('hotel','restaurant','taxi') NOT NULL,
    mode ENUM('mock','real') NOT NULL,
    reference_id VARCHAR(200) COLLATE utf8mb4_bin NOT NULL,
    status_snapshot VARCHAR(200) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_external_request_reference (user_id, service, mode, reference_id),
    KEY ix_external_request_user (user_id, id),
    CONSTRAINT fk_external_request_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
