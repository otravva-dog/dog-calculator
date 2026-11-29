-- Explicit upgrade only. Catalog editors are appointed by a hosting CLI command.
CREATE TABLE IF NOT EXISTS user_roles(
 user_id BIGINT UNSIGNED NOT NULL,role VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at VARCHAR(30) NOT NULL,PRIMARY KEY(user_id,role),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT INTO schema_migrations(version,applied_at) VALUES(2,DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m-%dT%H:%i:%sZ'));
