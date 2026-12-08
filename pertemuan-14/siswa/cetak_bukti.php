<?php
$base = '../';
require '../config/database.php';
require '../includes/auth.php';
require '../includes/jadwal.php';
require '../vendor/fpdf/fpdf.php';

require_roles(['siswa', 'admin', 'panitia', 'verifikator'], $base);

if ($_SESSION['role'] === 'siswa') {
	$sql = "SELECT p.id_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
	               s.nisn, s.nama_lengkap, s.jenis_kelamin, s.tempat_lahir,
	               s.tanggal_lahir, s.alamat, s.asal_sekolah, s.no_hp,
	               u.email, j.kode_jurusan, j.nama_jurusan,
	               (SELECT b.nama_file FROM berkas b
	                WHERE b.id_pendaftaran = p.id_pendaftaran AND b.jenis_berkas = 'pas_foto'
	                ORDER BY b.id_berkas DESC LIMIT 1) AS pas_foto
	        FROM pendaftaran p
	        JOIN siswa s ON p.id_siswa = s.id_siswa
	        JOIN users u ON s.id_user = u.id_user
	        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
	        WHERE s.id_user = ? AND p.tahun_ajaran = ?
	        LIMIT 1";
	$stmt = mysqli_prepare($conn, $sql);
	mysqli_stmt_bind_param($stmt, 'is', $_SESSION['id_user'], $tahun_ajaran);
} else {
	$id_pendaftaran = (int) ($_GET['id'] ?? 0);
	if ($id_pendaftaran <= 0) {
		set_flash('warning', 'Pilih pendaftar yang ingin dicetak buktinya.');
		header('Location: ' . dashboard_url($base));
		exit;
	}

	$sql = "SELECT p.id_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
	               s.nisn, s.nama_lengkap, s.jenis_kelamin, s.tempat_lahir,
	               s.tanggal_lahir, s.alamat, s.asal_sekolah, s.no_hp,
	               u.email, j.kode_jurusan, j.nama_jurusan,
	               (SELECT b.nama_file FROM berkas b
	                WHERE b.id_pendaftaran = p.id_pendaftaran AND b.jenis_berkas = 'pas_foto'
	                ORDER BY b.id_berkas DESC LIMIT 1) AS pas_foto
	        FROM pendaftaran p
	        JOIN siswa s ON p.id_siswa = s.id_siswa
	        JOIN users u ON s.id_user = u.id_user
	        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
	        WHERE p.id_pendaftaran = ?
	        LIMIT 1";
	$stmt = mysqli_prepare($conn, $sql);
	mysqli_stmt_bind_param($stmt, 'i', $id_pendaftaran);
}

mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
	set_flash('warning', 'Data pendaftaran belum tersedia untuk dicetak.');
	header('Location: ' . dashboard_url($base));
	exit;
}

$tahun_kode = substr($data['tahun_ajaran'], 0, 4);
$no_daftar = sprintf('PPDB-%s-%04d', $tahun_kode, $data['id_pendaftaran']);
$jk = $data['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan';
$ttl = ($data['tempat_lahir'] ?: '-') . ', ' . ($data['tanggal_lahir'] ? date('d-m-Y', strtotime($data['tanggal_lahir'])) : '-');
$tgl_daftar = date('d-m-Y H:i', strtotime($data['tanggal_daftar']));

$status_label = [
	'menunggu'     => 'MENUNGGU VERIFIKASI',
	'diverifikasi' => 'DIVERIFIKASI',
	'diterima'     => 'DITERIMA',
	'ditolak'      => 'DITOLAK',
];
$status_teks = $status_label[$data['status']] ?? strtoupper($data['status']);

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetMargins(20, 18, 20);
$pdf->AddPage();

$pdf->SetTextColor(31, 77, 58);
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 7, 'SMK NUSANTARA SURABAYA', 0, 1, 'C');

$pdf->SetTextColor(80, 80, 80);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 5, 'Jl. Nusantara Raya No. 17, Surabaya | Telp. (031) 555-0192 | ppdb@smknusantara.sch.id', 0, 1, 'C');

$pdf->SetDrawColor(31, 77, 58);
$pdf->SetLineWidth(0.8);
$pdf->Line(20, 33, 190, 33);
$pdf->SetLineWidth(0.2);

$pdf->Ln(7);
$pdf->SetTextColor(27, 36, 32);
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 7, 'BUKTI PENDAFTARAN PESERTA DIDIK BARU', 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, 'Tahun Ajaran ' . $data['tahun_ajaran'], 0, 1, 'C');
$pdf->Ln(8);

$y_awal = $pdf->GetY();
$foto_x = 156;
$foto_y = $y_awal;
$foto_w = 34;
$foto_h = 45;

$foto_path = !empty($data['pas_foto']) ? (__DIR__ . '/../uploads/foto/' . $data['pas_foto']) : '';
$foto_valid = false;
if ($foto_path !== '' && is_file($foto_path)) {
	$info = @getimagesize($foto_path);
	if ($info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
		$foto_valid = true;
	}
}

$pdf->SetDrawColor(180, 195, 185);
$pdf->Rect($foto_x, $foto_y, $foto_w, $foto_h);
if ($foto_valid) {
	$pdf->Image($foto_path, $foto_x + 0.5, $foto_y + 0.5, $foto_w - 1, $foto_h - 1);
} else {
	$pdf->SetXY($foto_x, $foto_y + 19);
	$pdf->SetFont('Arial', 'I', 8);
	$pdf->SetTextColor(120, 120, 120);
	$pdf->Cell($foto_w, 5, 'Belum ada foto', 0, 0, 'C');
	$pdf->SetTextColor(27, 36, 32);
}

$pdf->SetXY(20, $y_awal);
$baris = [
	['Nomor Pendaftaran', $no_daftar],
	['NISN', $data['nisn']],
	['Nama Lengkap', $data['nama_lengkap']],
	['Email', $data['email']],
	['Jenis Kelamin', $jk],
	['Tempat, Tgl Lahir', $ttl],
	['Asal Sekolah', $data['asal_sekolah'] ?: '-'],
	['Nomor HP', $data['no_hp'] ?: '-'],
	['Jurusan Pilihan', $data['kode_jurusan'] . ' - ' . $data['nama_jurusan']],
	['Tanggal Daftar', $tgl_daftar],
];

foreach ($baris as $item) {
	$pdf->SetFont('Arial', 'B', 10);
	$pdf->Cell(42, 7.5, $item[0], 0, 0);
	$pdf->SetFont('Arial', '', 10);
	$pdf->Cell(4, 7.5, ':', 0, 0);
	$pdf->Cell(85, 7.5, $item[1], 0, 1);
}

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(42, 7.5, 'Alamat', 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(4, 7.5, ':', 0, 0);
$pdf->MultiCell(124, 6.5, $data['alamat'] ?: '-', 0, 'L');

$pdf->Ln(8);
$pdf->SetFillColor(238, 243, 238);
$pdf->SetDrawColor(31, 77, 58);
$pdf->SetTextColor(31, 77, 58);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 11, 'STATUS PENDAFTARAN : ' . $status_teks, 1, 1, 'C', true);

$pdf->Ln(14);
$pdf->SetTextColor(27, 36, 32);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(110, 6, '', 0, 0);
$pdf->Cell(60, 6, 'Surabaya, ' . date('d-m-Y'), 0, 1, 'C');
$pdf->Cell(110, 6, '', 0, 0);
$pdf->Cell(60, 6, 'Panitia PPDB SMK Nusantara', 0, 1, 'C');
$pdf->Ln(18);
$pdf->Cell(110, 6, '', 0, 0);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(60, 6, '( ________________________ )', 0, 1, 'C');

$pdf->Output('I', 'bukti_pendaftaran_' . $no_daftar . '.pdf');
