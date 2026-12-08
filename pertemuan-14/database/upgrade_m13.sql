USE db_ppdb_smk;

ALTER TABLE users
	MODIFY COLUMN role ENUM('admin', 'panitia', 'verifikator', 'siswa') NOT NULL DEFAULT 'siswa';

INSERT IGNORE INTO users (nama, email, password, role) VALUES
('Budi Santoso', 'panitia@smknusantara.sch.id', '$2y$10$saq5OtkBrhYwmieCi3thHu75F6uPyO0E4eDt1P8YWcnuKW7GY1/PC', 'panitia'),
('Siti Rahma', 'verifikator@smknusantara.sch.id', '$2y$10$E5Tz9q3sged7SCQo1qGWo.piZyj9wsAYhntxuiXuKIRrg101AiIwq', 'verifikator');
