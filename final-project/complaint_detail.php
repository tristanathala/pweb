<?php
require_once 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('
	SELECT c.*, u.nama AS pelapor, u.email AS email_pelapor, k.nama_kategori
	FROM complaints c
	JOIN users u ON c.id_user = u.id_user
	JOIN categories k ON c.id_kategori = k.id_kategori
	WHERE c.id_pengaduan = ? LIMIT 1
');
$stmt->bind_param('i', $id);
$stmt->execute();
$complaint = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$complaint) {
	set_flash('danger', 'Pengaduan tidak ditemukan.');
	header('Location: complaints.php');
	exit;
}
if (!is_admin() && (int)$complaint['id_user'] !== (int)$_SESSION['user_id']) {
	set_flash('danger', 'Anda tidak memiliki izin melihat pengaduan ini.');
	header('Location: complaints.php');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
	$newStatus = $_POST['status'] ?? $complaint['status'];
	$isiTanggapan = trim($_POST['isi_tanggapan'] ?? '');
	$validStatuses = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];

	if (in_array($newStatus, $validStatuses, true)) {
		$upd = $conn->prepare('UPDATE complaints SET status = ? WHERE id_pengaduan = ?');
		$upd->bind_param('si', $newStatus, $id);
		$upd->execute();
		$upd->close();
	}
	if ($isiTanggapan !== '') {
		$adminId = (int)$_SESSION['user_id'];
		$ins = $conn->prepare('INSERT INTO responses (id_pengaduan, id_admin, isi_tanggapan) VALUES (?, ?, ?)');
		$ins->bind_param('iis', $id, $adminId, $isiTanggapan);
		$ins->execute();
		$ins->close();
	}
	set_flash('success', 'Status dan tanggapan berhasil disimpan.');
	header('Location: complaint_detail.php?id=' . $id);
	exit;
}

$stmtRes = $conn->prepare('
	SELECT r.*, u.nama AS nama_admin
	FROM responses r
	JOIN users u ON r.id_admin = u.id_user
	WHERE r.id_pengaduan = ?
	ORDER BY r.created_at DESC
');
$stmtRes->bind_param('i', $id);
$stmtRes->execute();
$responses = $stmtRes->get_result();

$pageTitle = 'Detail Pengaduan #' . $id;
require_once 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
	<h4 class="mb-0">Detail Pengaduan #<?= (int)$complaint['id_pengaduan'] ?></h4>
	<div class="d-flex gap-2">
		<a href="export_pdf.php?id=<?= (int)$complaint['id_pengaduan'] ?>" target="_blank" class="btn btn-outline-danger btn-sm">Cetak PDF</a>
		<a href="complaints.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
	</div>
</div>

<div class="row g-4">
	<div class="col-lg-7">
		<div class="card shadow-sm mb-3">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-start mb-2">
					<h5 class="mb-0"><?= e($complaint['judul']) ?></h5>
					<?= status_badge($complaint['status']) ?>
				</div>
				<p class="text-muted small mb-3">
					Kategori: <strong><?= e($complaint['nama_kategori']) ?></strong> &middot;
					Lokasi: <strong><?= e($complaint['lokasi']) ?></strong> &middot;
					Pelapor: <strong><?= e($complaint['pelapor']) ?></strong><br>
					Dikirim: <?= date('d/m/Y H:i', strtotime($complaint['created_at'])) ?>
				</p>
				<p><?= nl2br(e($complaint['deskripsi'])) ?></p>
				<?php if ($complaint['foto']): ?>
					<hr>
					<div class="fw-semibold small mb-2">Foto Bukti:</div>
					<img src="uploads/<?= e($complaint['foto']) ?>" alt="Bukti Pengaduan" class="img-fluid rounded border" style="max-height:360px;">
				<?php endif; ?>
			</div>
		</div>

		<div class="card shadow-sm">
			<div class="card-header bg-white"><strong>Riwayat Tanggapan Petugas</strong></div>
			<div class="card-body">
				<?php if ($responses->num_rows === 0): ?>
					<p class="text-muted mb-0">Belum ada tanggapan dari petugas.</p>
				<?php else: ?>
					<?php while ($resp = $responses->fetch_assoc()): ?>
						<div class="border rounded p-3 mb-2 bg-light">
							<div class="d-flex justify-content-between small text-muted mb-1">
								<strong><?= e($resp['nama_admin']) ?></strong>
								<span><?= date('d/m/Y H:i', strtotime($resp['created_at'])) ?></span>
							</div>
							<div><?= nl2br(e($resp['isi_tanggapan'])) ?></div>
						</div>
					<?php endwhile; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<?php if (is_admin()): ?>
	<div class="col-lg-5">
		<div class="card shadow-sm">
			<div class="card-header bg-white"><strong>Tindak Lanjut Admin</strong></div>
			<div class="card-body">
				<form method="POST">
					<div class="mb-3">
						<label class="form-label">Ubah Status</label>
						<select name="status" class="form-select">
							<?php foreach (['Menunggu', 'Diproses', 'Selesai', 'Ditolak'] as $st): ?>
								<option value="<?= $st ?>" <?= $complaint['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="mb-3">
						<label class="form-label">Catatan Tanggapan</label>
						<textarea name="isi_tanggapan" rows="4" class="form-control" placeholder="Tulis progres penanganan atau hasil tindak lanjut..."></textarea>
					</div>
					<button type="submit" class="btn btn-primary w-100">Simpan Tanggapan</button>
				</form>
			</div>
		</div>
	</div>
	<?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
