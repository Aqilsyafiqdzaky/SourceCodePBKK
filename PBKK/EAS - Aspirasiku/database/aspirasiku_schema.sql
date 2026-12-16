-- Schema database Aspirasiku (MySQL 8+)
-- Untuk instalasi aplikasi, perintah `php artisan migrate --seed` direkomendasikan.
CREATE DATABASE IF NOT EXISTS aspirasiku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aspirasiku;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'pelapor',
  email_verified_at TIMESTAMP NULL,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX users_role_index (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE,
  slug VARCHAR(255) NOT NULL UNIQUE,
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX categories_is_active_index (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE statuses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(50) NOT NULL,
  color VARCHAR(20) NOT NULL DEFAULT 'secondary',
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE complaints (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_number VARCHAR(30) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  status_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX complaints_user_created_index (user_id, created_at),
  INDEX complaints_status_created_index (status_id, created_at),
  CONSTRAINT complaints_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT complaints_category_fk FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT complaints_status_fk FOREIGN KEY (status_id) REFERENCES statuses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE complaint_evidences (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_id BIGINT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  file_content LONGTEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT complaint_evidences_complaint_fk FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE complaint_status_histories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_id BIGINT UNSIGNED NOT NULL,
  from_status_id BIGINT UNSIGNED NULL,
  to_status_id BIGINT UNSIGNED NOT NULL,
  changed_by BIGINT UNSIGNED NOT NULL,
  note TEXT NULL,
  evidence_path VARCHAR(255) NULL,
  evidence_original_name VARCHAR(255) NULL,
  evidence_mime_type VARCHAR(120) NULL,
  evidence_size BIGINT UNSIGNED NULL,
  evidence_content LONGTEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX complaint_status_history_complaint_created_index (complaint_id, created_at),
  CONSTRAINT complaint_status_histories_complaint_fk FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
  CONSTRAINT complaint_status_histories_from_fk FOREIGN KEY (from_status_id) REFERENCES statuses(id) ON DELETE SET NULL,
  CONSTRAINT complaint_status_histories_to_fk FOREIGN KEY (to_status_id) REFERENCES statuses(id) ON DELETE RESTRICT,
  CONSTRAINT complaint_status_histories_user_fk FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE complaint_responses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT complaint_responses_complaint_fk FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
  CONSTRAINT complaint_responses_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO statuses (code, name, color, position, created_at, updated_at) VALUES
('submitted', 'Dikirim', 'secondary', 1, NOW(), NOW()),
('verified', 'Diverifikasi', 'info', 2, NOW(), NOW()),
('processing', 'Diproses', 'warning', 3, NOW(), NOW()),
('completed', 'Selesai', 'success', 4, NOW(), NOW()),
('rejected', 'Ditolak', 'danger', 5, NOW(), NOW());

INSERT INTO categories (name, slug, description, is_active, created_at, updated_at) VALUES
('Infrastruktur', 'infrastruktur', 'Kategori Infrastruktur', 1, NOW(), NOW()),
('Kebersihan dan Lingkungan', 'kebersihan-dan-lingkungan', 'Kategori Kebersihan dan Lingkungan', 1, NOW(), NOW()),
('Pelayanan', 'pelayanan', 'Kategori Pelayanan', 1, NOW(), NOW()),
('Keamanan', 'keamanan', 'Kategori Keamanan', 1, NOW(), NOW()),
('Fasilitas Umum', 'fasilitas-umum', 'Kategori Fasilitas Umum', 1, NOW(), NOW()),
('Lainnya', 'lainnya', 'Kategori Lainnya', 1, NOW(), NOW());
