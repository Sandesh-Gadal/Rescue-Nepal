-- Nepal Rescue — database schema
-- Run once against a fresh database: mysql -u USER -p DBNAME < database/schema.sql

CREATE TABLE IF NOT EXISTS provinces (
  id INT PRIMARY KEY,
  name_en VARCHAR(100) NOT NULL,
  name_np VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS districts (
  id INT PRIMARY KEY,
  province_id INT NOT NULL,
  name_en VARCHAR(100) NOT NULL,
  name_np VARCHAR(100) NOT NULL,
  FOREIGN KEY (province_id) REFERENCES provinces(id) ON DELETE CASCADE,
  INDEX idx_districts_province (province_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS municipalities (
  id INT PRIMARY KEY,
  district_id INT NOT NULL,
  name_en VARCHAR(150) NOT NULL,
  name_np VARCHAR(150) NOT NULL,
  FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE CASCADE,
  INDEX idx_municipalities_district (district_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wards (
  id INT PRIMARY KEY,
  municipality_id INT NOT NULL,
  ward_no INT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (municipality_id) REFERENCES municipalities(id) ON DELETE CASCADE,
  INDEX idx_wards_municipality (municipality_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reports (
  id INT PRIMARY KEY AUTO_INCREMENT,
  case_id VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  age INT NOT NULL,
  gender VARCHAR(30) NOT NULL,
  identity_type ENUM('tourist','local_resident','domestic_visitor','other') NOT NULL DEFAULT 'local_resident',
  province_id INT NULL,
  district_id INT NULL,
  municipality_id INT NULL,
  ward_no INT NULL,
  address_detail VARCHAR(255) NULL,
  purpose TEXT NULL,
  vehicle_number VARCHAR(50) NULL,
  last_contacted_ad DATETIME NOT NULL,
  photo_path VARCHAR(255) NOT NULL,
  contact_name VARCHAR(150) NOT NULL,
  contact_phone VARCHAR(20) NOT NULL,
  status ENUM('missing','found','deceased') NOT NULL DEFAULT 'missing',
  status_note TEXT NULL,
  resolved_location VARCHAR(255) NULL,
  resolved_at DATETIME NULL,
  resolution_photo_path VARCHAR(255) NULL,
  resolved_latitude DECIMAL(10,7) NULL,
  resolved_longitude DECIMAL(10,7) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (province_id) REFERENCES provinces(id) ON DELETE SET NULL,
  FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL,
  FOREIGN KEY (municipality_id) REFERENCES municipalities(id) ON DELETE SET NULL,
  INDEX idx_reports_status (status),
  INDEX idx_reports_full_name (full_name),
  INDEX idx_reports_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rescue_requests (
  id INT PRIMARY KEY AUTO_INCREMENT,
  case_id VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  address TEXT NOT NULL,
  contact_phone VARCHAR(20) NOT NULL,
  total_persons INT NOT NULL,
  situation VARCHAR(100) NOT NULL,
  photo_path VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  additional_notes TEXT NULL,
  status ENUM('waiting','rescued') NOT NULL DEFAULT 'waiting',
  status_note TEXT NULL,
  resolved_at DATETIME NULL,
  resolution_photo_path VARCHAR(255) NULL,
  resolved_latitude DECIMAL(10,7) NULL,
  resolved_longitude DECIMAL(10,7) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rescue_status (status),
  INDEX idx_rescue_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
