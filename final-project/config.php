<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$dbConfigPath = __DIR__ . '/db_config.php';
if (!file_exists($dbConfigPath)) {
	die('File db_config.php belum dibuat. Salin db_config.example.php menjadi db_config.php lalu isi kredensial MySQL Anda.');
}
require_once $dbConfigPath;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
	$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
	$conn->set_charset('utf8mb4');
} catch (Exception $e) {
	die('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah di-import.');
}

function seed_demo_data(mysqli $conn): void {
	$res = $conn->query('SELECT COUNT(*) AS total FROM users');
	$row = $res->fetch_assoc();
	if ((int)$row['total'] > 0) {
		return;
	}

	$adminPass = password_hash('admin123', PASSWORD_DEFAULT);
	$userPass = password_hash('user123', PASSWORD_DEFAULT);

	$stmt = $conn->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
	$adminName = 'Admin Sarpras';
	$adminEmail = 'admin@kampus.ac.id';
	$adminRole = 'admin';
	$stmt->bind_param('ssss', $adminName, $adminEmail, $adminPass, $adminRole);
	$stmt->execute();
	$adminId = $conn->insert_id;

	$userName = 'Tristan Mahasiswa';
	$userEmail = 'user@kampus.ac.id';
	$userRole = 'user';
	$stmt->bind_param('ssss', $userName, $userEmail, $userPass, $userRole);
	$stmt->execute();
	$userId = $conn->insert_id;
	$stmt->close();

	$catRes = $conn->query('SELECT id_kategori FROM categories ORDER BY id_kategori ASC LIMIT 2');
	$catIds = [];
	while ($c = $catRes->fetch_assoc()) {
		$catIds[] = (int)$c['id_kategori'];
	}
	if (count($catIds) >= 2) {
		$stmtC = $conn->prepare('INSERT INTO complaints (id_user, id_kategori, judul, deskripsi, lokasi, status) VALUES (?, ?, ?, ?, ?, ?)');
		$j1 = 'Proyektor Ruang 105 Mati Total';
		$d1 = 'Proyektor tidak menyala saat dipakai kuliah pagi, kabel HDMI sudah dicoba diganti namun tetap gelap.';
		$l1 = 'Gedung Teknik Informatika R.105';
		$s1 = 'Diproses';
		$stmtC->bind_param('iissss', $userId, $catIds[0], $j1, $d1, $l1, $s1);
		$stmtC->execute();
		$compId = $conn->insert_id;

		$j2 = 'WiFi Lab LP2 Sering Putus';
		$d2 = 'Koneksi internet di sisi belakang ruangan sering terputus setiap 10 menit saat praktikum.';
		$l2 = 'Lab Pemrograman 2 (LP2)';
		$s2 = 'Menunggu';
		$stmtC->bind_param('iissss', $userId, $catIds[1], $j2, $d2, $l2, $s2);
		$stmtC->execute();
		$stmtC->close();

		$stmtR = $conn->prepare('INSERT INTO responses (id_pengaduan, id_admin, isi_tanggapan) VALUES (?, ?, ?)');
		$msg = 'Laporan diterima. Teknisi sarpras sedang mengecek lampu proyektor dan kabel daya hari ini.';
		$stmtR->bind_param('iis', $compId, $adminId, $msg);
		$stmtR->execute();
		$stmtR->close();
	}
}

seed_demo_data($conn);

function e(?string $str): string {
	return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool {
	return isset($_SESSION['user_id']);
}

function is_admin(): bool {
	return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login(): void {
	if (!is_logged_in()) {
		header('Location: login.php');
		exit;
	}
}

function require_admin(): void {
	require_login();
	if (!is_admin()) {
		set_flash('danger', 'Akses ditolak. Halaman ini khusus Admin.');
		header('Location: dashboard.php');
		exit;
	}
}

function set_flash(string $type, string $message): void {
	$_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
	if (!isset($_SESSION['flash'])) {
		return null;
	}
	$flash = $_SESSION['flash'];
	unset($_SESSION['flash']);
	return $flash;
}

function status_badge(string $status): string {
	$map = [
		'Menunggu' => 'warning text-dark',
		'Diproses' => 'info text-dark',
		'Selesai'  => 'success',
		'Ditolak'  => 'danger',
	];
	$cls = $map[$status] ?? 'secondary';
	return '<span class="badge bg-' . $cls . '">' . e($status) . '</span>';
}

function handle_photo_upload(array $file, ?string $oldPhoto = null): array {
	if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
		return ['ok' => true, 'filename' => $oldPhoto];
	}
	if ($file['error'] !== UPLOAD_ERR_OK) {
		return ['ok' => false, 'error' => 'Gagal mengunggah file foto.'];
	}
	if ($file['size'] > 2 * 1024 * 1024) {
		return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
	}
	$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
	$allowed = ['jpg', 'jpeg', 'png', 'webp'];
	if (!in_array($ext, $allowed, true)) {
		return ['ok' => false, 'error' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.'];
	}
	if (@getimagesize($file['tmp_name']) === false) {
		return ['ok' => false, 'error' => 'File yang diunggah bukan gambar yang valid.'];
	}

	$uploadDir = __DIR__ . '/uploads/';
	if (!is_dir($uploadDir)) {
		mkdir($uploadDir, 0755, true);
	}
	$newName = 'bukti_' . uniqid('', true) . '.' . $ext;
	if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
		return ['ok' => false, 'error' => 'Gagal menyimpan file ke folder uploads.'];
	}
	if ($oldPhoto && file_exists($uploadDir . $oldPhoto)) {
		@unlink($uploadDir . $oldPhoto);
	}
	return ['ok' => true, 'filename' => $newName];
}
