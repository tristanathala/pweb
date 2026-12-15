<?php
require_once 'config.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$stats = ['Total' => 0, 'Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0];

if (is_admin()) {
	$res = $conn->query('SELECT status, COUNT(*) AS jml FROM complaints GROUP BY status');
} else {
	$stmt = $conn->prepare('SELECT status, COUNT(*) AS jml FROM complaints WHERE id_user = ? GROUP BY status');
	$stmt->bind_param('i', $userId);
	$stmt->execute();
	$res = $stmt->get_result();
}

while ($r = $res->fetch_assoc()) {
	$stats['Total'] += (int)$r['jml'];
	if (isset($stats[$r['status']])) {
		$stats[$r['status']] = (int)$r['jml'];
	}
}

if (is_admin()) {
	$recent = $conn->query('
		SELECT c.*, u.nama AS pelapor, k.nama_kategori
		FROM complaints c
		JOIN users u ON c.id_user = u.id_user
		JOIN categories k ON c.id_kategori = k.id_kategori
		ORDER BY c.created_at DESC LIMIT 5
	');
} else {
	$stmtRec = $conn->prepare('
		SELECT c.*, u.nama AS pelapor, k.nama_kategori
		FROM complaints c
		JOIN users u ON c.id_user = u.id_user
		JOIN categories k ON c.id_kategori = k.id_kategori
		WHERE c.id_user = ?
		ORDER BY c.created_at DESC LIMIT 5
	');
	$stmtRec->bind_param('i', $userId);
	$stmtRec->execute();
	$recent = $stmtRec->get_result();
}

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
	<h4 class="mb-0">Dashboard Pengaduan</h4>
	<div class="d-flex gap-2">
		<a href="complaint_form.php" class="btn btn-primary btn-sm">+ Buat Pengaduan</a>
		<a href="export_pdf.php" target="_blank" class="btn btn-outline-danger btn-sm">Export PDF</a>
	</div>
</div>

<div class="row g-3 mb-4">
	<div class="col-6 col-md-3">
		<div class="card border-primary">
			<div class="card-body">
				<div class="text-muted small">Total Pengaduan</div>
				<h3 class="mb-0"><?= $stats['Total'] ?></h3>
			</div>
		</div>
	</div>
	<div class="col-6 col-md-3">
		<div class="card border-warning">
			<div class="card-body">
				<div class="text-muted small">Menunggu</div>
				<h3 class="mb-0"><?= $stats['Menunggu'] ?></h3>
			</div>
		</div>
	</div>
	<div class="col-6 col-md-3">
		<div class="card border-info">
			<div class="card-body">
				<div class="text-muted small">Diproses</div>
				<h3 class="mb-0"><?= $stats['Diproses'] ?></h3>
			</div>
		</div>
	</div>
	<div class="col-6 col-md-3">
		<div class="card border-success">
			<div class="card-body">
				<div class="text-muted small">Selesai</div>
				<h3 class="mb-0"><?= $stats['Selesai'] ?></h3>
			</div>
		</div>
	</div>
</div>

<div class="card shadow-sm">
	<div class="card-header bg-white d-flex justify-content-between align-items-center">
		<strong>Pengaduan Terbaru</strong>
		<a href="complaints.php" class="btn btn-link btn-sm">Lihat Semua</a>
	</div>
	<div class="table-responsive">
		<table class="table table-hover mb-0 align-middle">
			<thead class="table-light">
				<tr>
					<th>Judul</th>
					<th>Kategori</th>
					<th>Pelapor</th>
					<th>Status</th>
					<th>Tanggal</th>
					<th>Aksi</th>
				</tr>
			</thead>
			<tbody>
			<?php if ($recent->num_rows === 0): ?>
				<tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengaduan.</td></tr>
			<?php else: ?>
				<?php while ($row = $recent->fetch_assoc()): ?>
				<tr>
					<td><?= e($row['judul']) ?></td>
					<td><?= e($row['nama_kategori']) ?></td>
					<td><?= e($row['pelapor']) ?></td>
					<td><?= status_badge($row['status']) ?></td>
					<td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
					<td><a href="complaint_detail.php?id=<?= (int)$row['id_pengaduan'] ?>" class="btn btn-sm btn-outline-primary">Detail</a></td>
				</tr>
				<?php endwhile; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
<?php require_once 'includes/footer.php'; ?>
