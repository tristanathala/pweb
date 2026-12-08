<?php
$base = '../';
require '../config/database.php';
require '../includes/auth.php';
require '../includes/jadwal.php';
require '../vendor/fpdf/fpdf.php';

require_roles(['admin', 'panitia'], $base);

$sql = "SELECT p.id_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
               s.nisn, s.nama_lengkap, s.asal_sekolah,
               j.kode_jurusan, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        ORDER BY p.id_pendaftaran ASC";
$result = mysqli_query($conn, $sql);

$pendaftar = [];
$hitung = [
	'menunggu'     => 0,
	'diverifikasi' => 0,
	'diterima'     => 0,
	'ditolak'      => 0,
];

while ($row = mysqli_fetch_assoc($result)) {
	if (isset($hitung[$row['status']])) {
		$hitung[$row['status']]++;
	}
	$pendaftar[] = $row;
}

class LaporanPendaftarPDF extends FPDF
{
	public $tahun_ajaran;

	public function Header()
	{
		$this->SetTextColor(31, 77, 58);
		$this->SetFont('Arial', 'B', 15);
		$this->Cell(0, 7, 'SMK NUSANTARA SURABAYA', 0, 1, 'C');

		$this->SetTextColor(27, 36, 32);
		$this->SetFont('Arial', 'B', 11);
		$this->Cell(0, 6, 'LAPORAN DAFTAR PENDAFTAR PPDB TAHUN AJARAN ' . $this->tahun_ajaran, 0, 1, 'C');

		$this->SetDrawColor(31, 77, 58);
		$this->SetLineWidth(0.7);
		$this->Line(15, 28, 282, 28);
		$this->SetLineWidth(0.2);
		$this->Ln(6);

		$this->SetFillColor(31, 77, 58);
		$this->SetTextColor(255, 255, 255);
		$this->SetFont('Arial', 'B', 9);
		$this->Cell(10, 8, 'No', 1, 0, 'C', true);
		$this->Cell(32, 8, 'No. Pendaftaran', 1, 0, 'C', true);
		$this->Cell(28, 8, 'NISN', 1, 0, 'C', true);
		$this->Cell(42, 8, 'Nama Lengkap', 1, 0, 'L', true);
		$this->Cell(44, 8, 'Asal Sekolah', 1, 0, 'L', true);
		$this->Cell(60, 8, 'Jurusan', 1, 0, 'L', true);
		$this->Cell(26, 8, 'Status', 1, 0, 'C', true);
		$this->Cell(25, 8, 'Tgl Daftar', 1, 1, 'C', true);
	}

	public function Footer()
	{
		$this->SetY(-14);
		$this->SetFont('Arial', 'I', 8);
		$this->SetTextColor(110, 110, 110);
		$this->Cell(133, 6, 'Dicetak pada ' . date('d-m-Y H:i'), 0, 0, 'L');
		$this->Cell(134, 6, 'Halaman ' . $this->PageNo() . ' / {nb}', 0, 0, 'R');
	}
}

$pdf = new LaporanPendaftarPDF('L', 'mm', 'A4');
$pdf->tahun_ajaran = $tahun_ajaran;
$pdf->AliasNbPages();
$pdf->SetMargins(15, 13, 15);
$pdf->AddPage();

$pdf->SetTextColor(27, 36, 32);
$pdf->SetFont('Arial', '', 9);

if (empty($pendaftar)) {
	$pdf->Cell(267, 9, 'Belum ada data pendaftar.', 1, 1, 'C');
} else {
	$no = 1;
	foreach ($pendaftar as $row) {
		$tahun_kode = substr($row['tahun_ajaran'], 0, 4);
		$no_daftar = sprintf('PPDB-%s-%04d', $tahun_kode, $row['id_pendaftaran']);
		$jurusan = $row['kode_jurusan'] . ' - ' . $row['nama_jurusan'];
		$tgl = date('d-m-Y', strtotime($row['tanggal_daftar']));

		$pdf->Cell(10, 8, $no++, 1, 0, 'C');
		$pdf->Cell(32, 8, $no_daftar, 1, 0, 'C');
		$pdf->Cell(28, 8, $row['nisn'], 1, 0, 'C');
		$pdf->Cell(42, 8, $row['nama_lengkap'], 1, 0, 'L');
		$pdf->Cell(44, 8, $row['asal_sekolah'] ?: '-', 1, 0, 'L');
		$pdf->Cell(60, 8, $jurusan, 1, 0, 'L');
		$pdf->Cell(26, 8, ucfirst($row['status']), 1, 0, 'C');
		$pdf->Cell(25, 8, $tgl, 1, 1, 'C');
	}
}

$pdf->Ln(6);
$pdf->SetFont('Arial', 'B', 9);
$ringkasan = 'Total Pendaftar: ' . count($pendaftar)
	. '   |   Menunggu: ' . $hitung['menunggu']
	. '   |   Diverifikasi: ' . $hitung['diverifikasi']
	. '   |   Diterima: ' . $hitung['diterima']
	. '   |   Ditolak: ' . $hitung['ditolak'];
$pdf->Cell(0, 7, $ringkasan, 0, 1, 'L');

$pdf->Ln(6);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(200, 6, '', 0, 0);
$pdf->Cell(67, 6, 'Surabaya, ' . date('d-m-Y'), 0, 1, 'C');
$pdf->Cell(200, 6, '', 0, 0);
$pdf->Cell(67, 6, 'Panitia PPDB SMK Nusantara', 0, 1, 'C');
$pdf->Ln(14);
$pdf->Cell(200, 6, '', 0, 0);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(67, 6, '( ________________________ )', 0, 1, 'C');

$pdf->Output('I', 'laporan_pendaftar_ppdb.pdf');
