<?php
$base = '../../';
require '../../config/database.php';
require '../../includes/auth.php';

require_roles(['admin'], $base);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: index.php');
	exit;
}

$id_user = (int) ($_POST['id_user'] ?? 0);
if ($id_user <= 0) {
	set_flash('danger', 'ID pengguna tidak valid.');
	header('Location: index.php');
	exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id_user, nama, role FROM users WHERE id_user = ?');
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$target = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$target) {
	set_flash('danger', 'Pengguna tidak ditemukan.');
	header('Location: index.php');
	exit;
}

if ($id_user === (int) $_SESSION['id_user']) {
	set_flash('danger', 'Tidak dapat menghapus akun yang sedang digunakan untuk login.');
	header('Location: index.php');
	exit;
}

if ($target['role'] === 'admin') {
	$res_admin = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
	$total_admin = (int) (mysqli_fetch_assoc($res_admin)['total'] ?? 0);
	if ($total_admin <= 1) {
		set_flash('danger', 'Tidak dapat menghapus admin terakhir di sistem.');
		header('Location: index.php');
		exit;
	}
}

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM siswa WHERE id_user = ?');
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$jml_siswa = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM riwayat_status WHERE id_admin = ?');
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$jml_riwayat = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
mysqli_stmt_close($stmt);

if ($jml_siswa > 0 || $jml_riwayat > 0) {
	set_flash('danger', 'Pengguna "' . $target['nama'] . '" tidak dapat dihapus karena masih memiliki riwayat data pendaftaran di sistem.');
	header('Location: index.php');
	exit;
}

$stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id_user = ?');
mysqli_stmt_bind_param($stmt, 'i', $id_user);
$berhasil = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($berhasil) {
	set_flash('success', 'Pengguna "' . $target['nama'] . '" berhasil dihapus.');
} else {
	set_flash('danger', 'Gagal menghapus pengguna.');
}

header('Location: index.php');
exit;
