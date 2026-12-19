-- Apply to older installations after backing up, not fresh databases.
CREATE TABLE IF NOT EXISTS login_attempts (
  bucket CHAR(64) NOT NULL,
  window_id BIGINT NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, window_id),
  INDEX (window_id)
);
