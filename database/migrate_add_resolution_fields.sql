-- Adds the "found/deceased" resolution fields used by the public update.php
-- form (update.php). Only needed if you already ran schema.sql before these
-- columns existed — a fresh schema.sql install already includes them.
ALTER TABLE reports
  ADD COLUMN resolved_location VARCHAR(255) NULL AFTER status_note,
  ADD COLUMN resolved_at DATETIME NULL AFTER resolved_location,
  ADD COLUMN resolution_photo_path VARCHAR(255) NULL AFTER resolved_at;
