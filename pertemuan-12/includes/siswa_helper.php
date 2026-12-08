<?php
function get_siswa_by_user($conn, $id_user)
{
	$stmt = mysqli_prepare($conn, 'SELECT * FROM siswa WHERE id_user = ?');
	mysqli_stmt_bind_param($stmt, 'i', $id_user);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$row = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);
	return $row ?: null;
}

function get_pendaftaran_aktif($conn, $id_siswa, $tahun_ajaran)
{
	$sql = 'SELECT p.*, j.kode_jurusan, j.nama_jurusan, j.kuota
			FROM pendaftaran p
			JOIN jurusan j ON p.id_jurusan = j.id_jurusan
			WHERE p.id_siswa = ? AND p.tahun_ajaran = ?';
	$stmt = mysqli_prepare($conn, $sql);
	mysqli_stmt_bind_param($stmt, 'is', $id_siswa, $tahun_ajaran);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$row = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);
	return $row ?: null;
}

function get_pas_foto($conn, $id_pendaftaran)
{
	$sql = "SELECT * FROM berkas WHERE id_pendaftaran = ? AND jenis_berkas = 'pas_foto' ORDER BY id_berkas DESC LIMIT 1";
	$stmt = mysqli_prepare($conn, $sql);
	mysqli_stmt_bind_param($stmt, 'i', $id_pendaftaran);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$row = mysqli_fetch_assoc($result);
	mysqli_stmt_close($stmt);
	return $row ?: null;
}

function badge_status($status)
{
	$map = [
		'menunggu'     => ['Menunggu verifikasi', 'text-bg-warning'],
		'diverifikasi' => ['Diverifikasi', 'text-bg-info'],
		'diterima'     => ['Diterima', 'text-bg-success'],
		'ditolak'      => ['Ditolak', 'text-bg-danger'],
	];

	$item = $map[$status] ?? [ucfirst($status), 'text-bg-secondary'];
	return '<span class="badge ' . $item[1] . '">' . e($item[0]) . '</span>';
}
