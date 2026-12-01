USE hunaarteen;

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
