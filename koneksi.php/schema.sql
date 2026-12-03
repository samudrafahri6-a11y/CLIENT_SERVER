-- Jalankan sekali melalui phpMyAdmin untuk menyiapkan database.
CREATE DATABASE IF NOT EXISTS roti;
USE roti;

CREATE TABLE IF NOT EXISTS login (
    username VARCHAR(100) NOT NULL PRIMARY KEY,
    password VARCHAR(255) NOT NULL,
    jenis_kelamin VARCHAR(30) NOT NULL DEFAULT '',
    kelompok_umur VARCHAR(30) NOT NULL DEFAULT '',
    negara VARCHAR(100) NOT NULL DEFAULT '',
    provinsi VARCHAR(150) NOT NULL DEFAULT '',
    kota_kabupaten VARCHAR(150) NOT NULL DEFAULT '',
    kecamatan VARCHAR(150) NOT NULL DEFAULT '',
    jumlah_login INT UNSIGNED NOT NULL DEFAULT 0,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    otp_code VARCHAR(255) DEFAULT NULL,
    otp_expired_at DATETIME DEFAULT NULL,
    otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    otp_sent_at DATETIME DEFAULT NULL,
    otp_resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    otp_resend_window_at DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE login
    MODIFY username VARCHAR(100) NOT NULL,
    MODIFY password VARCHAR(255) NOT NULL;

ALTER TABLE login
    ADD COLUMN IF NOT EXISTS negara VARCHAR(100) NOT NULL DEFAULT '' AFTER password,
    ADD COLUMN IF NOT EXISTS provinsi VARCHAR(150) NOT NULL DEFAULT '' AFTER negara,
    ADD COLUMN IF NOT EXISTS kota_kabupaten VARCHAR(150) NOT NULL DEFAULT '' AFTER provinsi,
    ADD COLUMN IF NOT EXISTS kecamatan VARCHAR(150) NOT NULL DEFAULT '' AFTER kota_kabupaten,
    ADD COLUMN IF NOT EXISTS jenis_kelamin VARCHAR(30) NOT NULL DEFAULT '' AFTER password,
    ADD COLUMN IF NOT EXISTS kelompok_umur VARCHAR(30) NOT NULL DEFAULT '' AFTER jenis_kelamin,
    ADD COLUMN IF NOT EXISTS jumlah_login INT UNSIGNED NOT NULL DEFAULT 0 AFTER kecamatan,
    ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER jumlah_login,
    ADD COLUMN IF NOT EXISTS otp_code VARCHAR(255) DEFAULT NULL AFTER is_verified,
    ADD COLUMN IF NOT EXISTS otp_expired_at DATETIME DEFAULT NULL AFTER otp_code,
    ADD COLUMN IF NOT EXISTS otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER otp_expired_at,
    ADD COLUMN IF NOT EXISTS otp_sent_at DATETIME DEFAULT NULL AFTER otp_attempts,
    ADD COLUMN IF NOT EXISTS otp_resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER otp_sent_at,
    ADD COLUMN IF NOT EXISTS otp_resend_window_at DATETIME DEFAULT NULL AFTER otp_resend_count;

-- Existing accounts stay usable; newly created registrations use the false default.
ALTER TABLE login ALTER COLUMN is_verified SET DEFAULT 0;

ALTER TABLE login
    MODIFY username VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

ALTER TABLE login ENGINE=InnoDB;

SET @username_unique_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'login'
      AND INDEX_NAME = 'uq_login_username'
);
SET @add_username_unique_sql = IF(
    @username_unique_exists = 0,
    'ALTER TABLE login ADD UNIQUE KEY uq_login_username (username)',
    'SELECT 1'
);
PREPARE add_username_unique_stmt FROM @add_username_unique_sql;
EXECUTE add_username_unique_stmt;
DEALLOCATE PREPARE add_username_unique_stmt;

CREATE TABLE IF NOT EXISTS profil_pengguna (
    username VARCHAR(100) NOT NULL PRIMARY KEY,
    email VARCHAR(191) DEFAULT NULL UNIQUE,
    lokasi VARCHAR(600) NOT NULL,
    nomor_telepon VARCHAR(20) DEFAULT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE profil_pengguna
    MODIFY email VARCHAR(191) DEFAULT NULL,
    MODIFY lokasi VARCHAR(600) NOT NULL;

ALTER TABLE profil_pengguna
    MODIFY username VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

CREATE TABLE IF NOT EXISTS admin (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_access (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    password_hash VARCHAR(255) NOT NULL,
    diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS provinsi (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama_provinsi VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resep (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_provinsi INT UNSIGNED NOT NULL,
    nama_makanan VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    gambar VARCHAR(255) DEFAULT NULL,
    status_verifikasi VARCHAR(30) NOT NULL DEFAULT 'terverifikasi',
    sumber_referensi VARCHAR(500) DEFAULT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_resep_provinsi FOREIGN KEY (id_provinsi) REFERENCES provinsi(id) ON DELETE RESTRICT,
    INDEX idx_resep_provinsi (id_provinsi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE resep
    ADD COLUMN IF NOT EXISTS status_verifikasi VARCHAR(30) NOT NULL DEFAULT 'terverifikasi',
    ADD COLUMN IF NOT EXISTS sumber_referensi VARCHAR(500) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS bahan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_resep INT UNSIGNED NOT NULL,
    nama_bahan VARCHAR(150) NOT NULL,
    takaran VARCHAR(100) NOT NULL DEFAULT '',
    urutan TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_bahan_resep FOREIGN KEY (id_resep) REFERENCES resep(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alat (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_resep INT UNSIGNED NOT NULL,
    nama_alat VARCHAR(150) NOT NULL,
    urutan TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_alat_resep FOREIGN KEY (id_resep) REFERENCES resep(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS langkah (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_resep INT UNSIGNED NOT NULL,
    urutan TINYINT UNSIGNED NOT NULL,
    deskripsi TEXT NOT NULL,
    CONSTRAINT fk_langkah_resep FOREIGN KEY (id_resep) REFERENCES resep(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorit (
    username VARCHAR(100) NOT NULL,
    id_resep INT UNSIGNED NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (username, id_resep),
    CONSTRAINT fk_favorit_resep FOREIGN KEY (id_resep) REFERENCES resep(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO provinsi (nama_provinsi) VALUES
('Aceh'), ('Sumatera Utara'), ('Sumatera Barat'), ('Riau'), ('Kepulauan Riau'),
('Jambi'), ('Sumatera Selatan'), ('Bengkulu'), ('Lampung'), ('Bangka Belitung'),
('DKI Jakarta'), ('Banten'), ('Jawa Barat'), ('Jawa Tengah'), ('DI Yogyakarta'),
('Jawa Timur'), ('Bali'), ('Nusa Tenggara Barat'), ('Nusa Tenggara Timur'),
('Kalimantan Barat'), ('Kalimantan Tengah'), ('Kalimantan Selatan'), ('Kalimantan Timur'),
('Kalimantan Utara'), ('Sulawesi Utara'), ('Sulawesi Barat'), ('Sulawesi Tengah'),
('Sulawesi Selatan'), ('Sulawesi Tenggara'), ('Gorontalo'), ('Maluku'), ('Maluku Utara'),
('Papua'), ('Papua Barat'), ('Papua Barat Daya'), ('Papua Selatan'),
('Papua Tengah'), ('Papua Pegunungan');

INSERT IGNORE INTO resep (id_provinsi, nama_makanan, deskripsi, gambar)
SELECT id, 'Rendang', 'Masakan daging sapi kaya rempah khas Minangkabau.', NULL
FROM provinsi WHERE nama_provinsi = 'Sumatera Barat';

INSERT IGNORE INTO bahan (id_resep, nama_bahan, takaran, urutan)
SELECT r.id, 'Daging sapi', '1 kg', 1 FROM resep r WHERE r.nama_makanan = 'Rendang';

INSERT IGNORE INTO bahan (id_resep, nama_bahan, takaran, urutan)
SELECT r.id, 'Santan kelapa', '1 liter', 2 FROM resep r WHERE r.nama_makanan = 'Rendang';

INSERT IGNORE INTO alat (id_resep, nama_alat, urutan)
SELECT r.id, 'Wajan besar', 1 FROM resep r WHERE r.nama_makanan = 'Rendang';

INSERT IGNORE INTO langkah (id_resep, urutan, deskripsi)
SELECT r.id, 1, 'Haluskan semua bumbu dan tumis hingga harum.'
FROM resep r WHERE r.nama_makanan = 'Rendang';

INSERT IGNORE INTO langkah (id_resep, urutan, deskripsi)
SELECT r.id, 2, 'Masukkan daging, santan, lalu masak sambil diaduk hingga bumbu mengering.'
FROM resep r WHERE r.nama_makanan = 'Rendang';
