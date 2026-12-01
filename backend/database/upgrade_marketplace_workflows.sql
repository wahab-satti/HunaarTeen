USE hunaarteen;

ALTER TABLE users
 MODIFY role ENUM('teen','freelancer','parent','client','admin') NOT NULL,
 ADD COLUMN wallet_number VARCHAR(20) NULL AFTER wallet_provider,
 ADD COLUMN wallet_account_name VARCHAR(100) NULL AFTER wallet_number;

ALTER TABLE email_verifications
 MODIFY role ENUM('teen','freelancer','parent','client') NOT NULL;

ALTER TABLE gigs MODIFY status ENUM('open','awaiting_parent','awarded','in_progress','review','completed','disputed','cancelled') NOT NULL DEFAULT 'open';
ALTER TABLE gigs MODIFY gig_type ENUM('design','tutoring','writing','digital_help') NOT NULL;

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
