-- Adds the "Waiting for Rescue" flow: a new rescue_requests table, plus
-- resolved_latitude/resolved_longitude on reports (for pinning where a
-- missing person was found). Only needed on a DB where schema.sql already
-- ran before these existed — a fresh schema.sql install already has them.

ALTER TABLE reports
  ADD COLUMN resolved_latitude DECIMAL(10,7) NULL AFTER resolution_photo_path,
  ADD COLUMN resolved_longitude DECIMAL(10,7) NULL AFTER resolved_latitude;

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
