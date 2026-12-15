<?php
require_once 'config.php';
require_once 'lib/fpdf/fpdf.php';
require_login();

function pdf_text(?string $str): string {
	$text = (string)$str;
	if (function_exists('iconv')) {
		$converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
		if ($converted !== false) {
			return $converted;
		}
	}
	return $text;
}

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
	$stmt = $conn->prepare('
		SELECT c.*, u.nama AS pelapor, k.nama_kategori
		FROM complaints c
		JOIN users u ON c.id_user = u.id_user
		JOIN categories k ON c.id_kategori = k.id_kategori
		WHERE c.id_pengaduan = ? LIMIT 1
	');
	$stmt->bind_param('i', $id);
	$stmt->execute();
	$c = $stmt->get_result()->fetch_assoc();
	$stmt->close();

	if (!$c || (!is_admin() && (int)$c['id_user'] !== (int)$_SESSION['user_id'])) {
		die('Pengaduan tidak ditemukan atau akses ditolak.');
	}

	$pdf = new FPDF('P', 'mm', 'A4');
	$pdf->AddPage();
	$pdf->SetFont('Arial', 'B', 14);
	$pdf->Cell(0, 8, pdf_text('BERITA ACARA PENGADUAN #' . $c['id_pengaduan']), 0, 1, 'C');
	$pdf->SetFont('Arial', '', 9);
	$pdf->Cell(0, 6, pdf_text('Dicetak: ' . date('d/m/Y H:i') . ' | Sistem Pengaduan LaporKampus'), 0, 1, 'C');
	$pdf->Ln(4);
	$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
	$pdf->Ln(5);

	$rows = [
		'Judul' => $c['judul'],
		'Kategori' => $c['nama_kategori'],
		'Lokasi' => $c['lokasi'],
		'Pelapor' => $c['pelapor'],
		'Status' => $c['status'],
		'Tanggal' => date('d/m/Y H:i', strtotime($c['created_at'])),
	];
	foreach ($rows as $label => $val) {
		$pdf->SetFont('Arial', 'B', 10);
		$pdf->Cell(35, 7, $label, 0, 0);
		$pdf->SetFont('Arial', '', 10);
		$pdf->Cell(0, 7, ': ' . pdf_text($val), 0, 1);
	}

	$pdf->Ln(3);
	$pdf->SetFont('Arial', 'B', 10);
	$pdf->Cell(0, 7, 'Deskripsi Pengaduan:', 0, 1);
	$pdf->SetFont('Arial', '', 10);
	$pdf->MultiCell(0, 6, pdf_text($c['deskripsi']));

	$pdf->Ln(4);
	$pdf->SetFont('Arial', 'B', 10);
	$pdf->Cell(0, 7, 'Riwayat Tanggapan Petugas:', 0, 1);

	$stmtR = $conn->prepare('
		SELECT r.*, u.nama AS nama_admin
		FROM responses r
		JOIN users u ON r.id_admin = u.id_user
		WHERE r.id_pengaduan = ?
		ORDER BY r.created_at ASC
	');
	$stmtR->bind_param('i', $id);
	$stmtR->execute();
	$resR = $stmtR->get_result();

	if ($resR->num_rows === 0) {
		$pdf->SetFont('Arial', 'I', 10);
		$pdf->Cell(0, 6, '- Belum ada tanggapan dari petugas.', 0, 1);
	} else {
		while ($r = $resR->fetch_assoc()) {
			$pdf->SetFont('Arial', 'B', 9);
			$pdf->Cell(0, 6, pdf_text('[' . date('d/m/Y H:i', strtotime($r['created_at'])) . '] ' . $r['nama_admin']), 0, 1);
			$pdf->SetFont('Arial', '', 10);
			$pdf->MultiCell(0, 6, pdf_text($r['isi_tanggapan']));
			$pdf->Ln(2);
		}
	}
	$pdf->Output('I', 'pengaduan_' . $id . '.pdf');
	exit;
}

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$where = [];
$types = '';
$params = [];

if (!is_admin()) {
	$where[] = 'c.id_user = ?';
	$types .= 'i';
	$params[] = (int)$_SESSION['user_id'];
}
if ($q !== '') {
	$where[] = '(c.judul LIKE ? OR c.lokasi LIKE ?)';
	$like = '%' . $q . '%';
	$types .= 'ss';
	$params[] = $like;
	$params[] = $like;
}
if ($statusFilter !== '') {
	$where[] = 'c.status = ?';
	$types .= 's';
	$params[] = $statusFilter;
}

$sql = 'SELECT c.id_pengaduan, c.judul, c.lokasi, c.status, c.created_at, u.nama AS pelapor, k.nama_kategori
	FROM complaints c
	JOIN users u ON c.id_user = u.id_user
	JOIN categories k ON c.id_kategori = k.id_kategori';
if (!empty($where)) {
	$sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.created_at DESC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
	$stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, 'LAPORAN REKAP PENGADUAN KAMPUS', 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 6, pdf_text('Dicetak oleh: ' . $_SESSION['nama'] . ' | Tanggal: ' . date('d/m/Y H:i')), 0, 1, 'C');
$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(230, 230, 230);
$pdf->Cell(12, 8, 'No', 1, 0, 'C', true);
$pdf->Cell(85, 8, 'Judul Pengaduan', 1, 0, 'L', true);
$pdf->Cell(45, 8, 'Kategori', 1, 0, 'L', true);
$pdf->Cell(55, 8, 'Lokasi', 1, 0, 'L', true);
$pdf->Cell(35, 8, 'Pelapor', 1, 0, 'L', true);
$pdf->Cell(22, 8, 'Status', 1, 0, 'C', true);
$pdf->Cell(23, 8, 'Tanggal', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 9);
$no = 1;
while ($row = $result->fetch_assoc()) {
	$judul = strlen($row['judul']) > 42 ? substr($row['judul'], 0, 39) . '...' : $row['judul'];
	$lokasi = strlen($row['lokasi']) > 26 ? substr($row['lokasi'], 0, 23) . '...' : $row['lokasi'];
	$pdf->Cell(12, 7, (string)$no++, 1, 0, 'C');
	$pdf->Cell(85, 7, pdf_text($judul), 1, 0, 'L');
	$pdf->Cell(45, 7, pdf_text($row['nama_kategori']), 1, 0, 'L');
	$pdf->Cell(55, 7, pdf_text($lokasi), 1, 0, 'L');
	$pdf->Cell(35, 7, pdf_text($row['pelapor']), 1, 0, 'L');
	$pdf->Cell(22, 7, pdf_text($row['status']), 1, 0, 'C');
	$pdf->Cell(23, 7, date('d/m/Y', strtotime($row['created_at'])), 1, 1, 'C');
}

if ($no === 1) {
	$pdf->Cell(277, 8, 'Tidak ada data pengaduan.', 1, 1, 'C');
}

$pdf->Output('I', 'laporan_pengaduan.pdf');
