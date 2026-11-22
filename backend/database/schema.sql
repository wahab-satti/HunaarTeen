CREATE DATABASE IF NOT EXISTS hunaarteen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hunaarteen;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('teen','freelancer','parent','client','admin') NOT NULL,
 phone VARCHAR(20) NOT NULL,
 birth_date DATE NULL,
 wallet_provider ENUM('JazzCash','EasyPaisa') NULL,
 wallet_number VARCHAR(20) NULL,
 wallet_account_name VARCHAR(100) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS email_verifications (
 email VARCHAR(190) PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('teen','freelancer','parent','client') NOT NULL,
 phone VARCHAR(20) NOT NULL,
 birth_date DATE NULL,
 wallet_provider ENUM('JazzCash','EasyPaisa') NULL,
 otp_hash VARCHAR(255) NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME NOT NULL,
 last_sent_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS guardian_links (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teen_id BIGINT UNSIGNED NOT NULL,
 parent_id BIGINT UNSIGNED NOT NULL,
 wallet_number VARCHAR(20) NOT NULL,
 status ENUM('pending','approved') NOT NULL DEFAULT 'pending',
 otp_hash VARCHAR(255) NULL,
 otp_expires_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_teen_guardian (teen_id),
 CONSTRAINT fk_guardian_teen FOREIGN KEY (teen_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_guardian_parent FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gigs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 teen_id BIGINT UNSIGNED NULL,
 title VARCHAR(200) NOT NULL,
 description TEXT NOT NULL,
 budget DECIMAL(10,2) NOT NULL,
 gig_type ENUM('design','tutoring','writing','digital_help') NOT NULL,
 status ENUM('open','awaiting_parent','awarded','in_progress','review','completed','disputed','cancelled') NOT NULL DEFAULT 'open',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_gigs_status (status),
 CONSTRAINT fk_gig_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_gig_teen FOREIGN KEY (teen_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS freelancer_profiles (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 expertise VARCHAR(500) NOT NULL DEFAULT '',
 experience_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
 bio TEXT NOT NULL,
 portfolio_url VARCHAR(500) NULL,
 wallet_provider ENUM('JazzCash','EasyPaisa') NULL,
 wallet_number VARCHAR(20) NULL,
 wallet_account_name VARCHAR(100) NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gig_applications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 gig_id BIGINT UNSIGNED NOT NULL,
 freelancer_id BIGINT UNSIGNED NOT NULL,
 proposal TEXT NOT NULL,
 proposed_amount DECIMAL(10,2) NOT NULL,
 agreed_amount DECIMAL(10,2) NULL,
 status ENUM('pending','negotiating','agreed','selected','rejected','withdrawn','completed') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_gig_freelancer (gig_id,freelancer_id),
 INDEX idx_app_gig_status (gig_id,status),
 CONSTRAINT fk_application_gig FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE,
 CONSTRAINT fk_application_user FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS application_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 sender_id BIGINT UNSIGNED NOT NULL,
 message TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_messages_app (application_id,created_at),
 CONSTRAINT fk_message_application FOREIGN KEY (application_id) REFERENCES gig_applications(id) ON DELETE CASCADE,
 CONSTRAINT fk_message_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS application_offers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 offered_by BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 message VARCHAR(500) NOT NULL DEFAULT '',
 status ENUM('pending','accepted','declined','superseded') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_offer_application (application_id,status),
 CONSTRAINT fk_offer_application FOREIGN KEY (application_id) REFERENCES gig_applications(id) ON DELETE CASCADE,
 CONSTRAINT fk_offer_user FOREIGN KEY (offered_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS application_guardian_reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL UNIQUE,
 teen_id BIGINT UNSIGNED NOT NULL,
 parent_id BIGINT UNSIGNED NOT NULL,
 status ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
 requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 responded_at DATETIME NULL,
 CONSTRAINT fk_agr_application FOREIGN KEY (application_id) REFERENCES gig_applications(id) ON DELETE CASCADE,
 CONSTRAINT fk_agr_teen FOREIGN KEY (teen_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_agr_parent FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS freelancer_reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 gig_id BIGINT UNSIGNED NOT NULL UNIQUE,
 freelancer_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 review VARCHAR(1000) NOT NULL DEFAULT '',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_review_freelancer (freelancer_id),
 CONSTRAINT fk_review_gig FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE,
 CONSTRAINT fk_review_freelancer FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_review_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 message VARCHAR(1000) NOT NULL,
 read_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_notifications_user (user_id,read_at,created_at),
 CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gig_guardian_approvals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 gig_id BIGINT UNSIGNED NOT NULL,
 teen_id BIGINT UNSIGNED NOT NULL,
 parent_id BIGINT UNSIGNED NOT NULL,
 status ENUM('pending','approved','declined','accepted') NOT NULL DEFAULT 'pending',
 requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 responded_at DATETIME NULL,
 UNIQUE KEY uniq_gig_teen_approval (gig_id,teen_id),
 INDEX idx_parent_approval (parent_id,status),
 CONSTRAINT fk_ga_gig FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE,
 CONSTRAINT fk_ga_teen FOREIGN KEY (teen_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_ga_parent FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS submissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 gig_id BIGINT UNSIGNED NOT NULL,
 teen_id BIGINT UNSIGNED NOT NULL,
 stored_path VARCHAR(500) NOT NULL,
 original_name VARCHAR(255) NOT NULL,
 mime_type VARCHAR(80) NOT NULL,
 watermark_applied BOOLEAN NOT NULL DEFAULT FALSE,
 revision_notes TEXT NULL,
 submission_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_submission_gig (gig_id),
 CONSTRAINT fk_submission_gig FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE,
 CONSTRAINT fk_submission_teen FOREIGN KEY (teen_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 gig_id BIGINT UNSIGNED NOT NULL UNIQUE,
 payer_id BIGINT UNSIGNED NOT NULL,
 payee_id BIGINT UNSIGNED NULL,
 amount DECIMAL(10,2) NOT NULL,
 platform_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
 payout_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
 escrow_status ENUM('pending','held','released','refunded') NOT NULL DEFAULT 'pending',
 gateway_ref_no VARCHAR(100) NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_tx_gig FOREIGN KEY (gig_id) REFERENCES gigs(id) ON DELETE CASCADE,
 CONSTRAINT fk_tx_payer FOREIGN KEY (payer_id) REFERENCES users(id),
 CONSTRAINT fk_tx_payee FOREIGN KEY (payee_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS webhook_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 event_token VARCHAR(100) NOT NULL UNIQUE,
 event_type VARCHAR(100) NOT NULL,
 received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS skill_badges (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teen_id BIGINT UNSIGNED NOT NULL,
 badge_name VARCHAR(100) NOT NULL,
 score TINYINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_badge (teen_id,badge_name),
 CONSTRAINT fk_badge_teen FOREIGN KEY (teen_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
