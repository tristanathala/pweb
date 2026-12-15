<?php
require_once 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT id_user, status, foto FROM complaints WHERE id_pengaduan = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
	set_flash('danger', 'Data pengaduan tidak ditemukan.');
	header('Location: complaints.php');
	exit;
}

if (!is_admin() && ((int)$row['id_user'] !== (int)$_SESSION['user_id'] || $row['status'] !== 'Menunggu')) {
	set_flash('danger', 'Anda tidak memiliki izin menghapus pengaduan ini.');
	header('Location: complaints.php');
	exit;
}

$del = $conn->prepare('DELETE FROM complaints WHERE id_pengaduan = ?');
$del->bind_param('i', $id);
$del->execute();
$del->close();

if (!empty($row['foto'])) {
	$path = __DIR__ . '/uploads/' . $row['foto'];
	if (file_exists($path)) {
		@unlink($path);
	}
}

set_flash('success', 'Pengaduan berhasil dihapus.');
header('Location: complaints.php');
exit;
