-- Adds the "Person Identity" field to the missing-person report.
-- Only needed if reports already existed before this column did.
ALTER TABLE reports
  ADD COLUMN identity_type ENUM('tourist','local_resident','domestic_visitor','other')
  NOT NULL DEFAULT 'local_resident' AFTER gender;
