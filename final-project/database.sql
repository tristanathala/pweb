-- Database: db_pengaduan
CREATE DATABASE IF NOT EXISTS db_pengaduan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_pengaduan;

CREATE TABLE IF NOT EXISTS users (
	id_user INT AUTO_INCREMENT PRIMARY KEY,
	nama VARCHAR(100) NOT NULL,
	email VARCHAR(100) NOT NULL UNIQUE,
	password VARCHAR(255) NOT NULL,
	role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
	id_kategori INT AUTO_INCREMENT PRIMARY KEY,
	nama_kategori VARCHAR(80) NOT NULL,
	deskripsi VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS complaints (
	id_pengaduan INT AUTO_INCREMENT PRIMARY KEY,
	id_user INT NOT NULL,
	id_kategori INT NOT NULL,
	judul VARCHAR(150) NOT NULL,
	deskripsi TEXT NOT NULL,
	lokasi VARCHAR(120) NOT NULL,
	foto VARCHAR(255) DEFAULT NULL,
	status ENUM('Menunggu', 'Diproses', 'Selesai', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	CONSTRAINT fk_complaints_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
	CONSTRAINT fk_complaints_category FOREIGN KEY (id_kategori) REFERENCES categories(id_kategori) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS responses (
	id_tanggapan INT AUTO_INCREMENT PRIMARY KEY,
	id_pengaduan INT NOT NULL,
	id_admin INT NOT NULL,
	isi_tanggapan TEXT NOT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	CONSTRAINT fk_responses_complaint FOREIGN KEY (id_pengaduan) REFERENCES complaints(id_pengaduan) ON DELETE CASCADE,
	CONSTRAINT fk_responses_admin FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO categories (nama_kategori, deskripsi) VALUES
	('Fasilitas Kelas', 'Kerusakan proyektor, AC, kursi, papan tulis, atau lampu kelas'),
	('Jaringan & WiFi', 'Gangguan koneksi internet, router, atau akses jaringan kampus'),
	('Kebersihan & Sanitasi', 'Masalah kebersihan ruangan, toilet, atau area umum'),
	('Keamanan & Parkir', 'Keluhan terkait area parkir, penerangan jalan, atau keamanan');
