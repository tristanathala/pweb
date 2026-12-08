<?php
$base = '../';
require '../config/database.php';
require '../includes/auth.php';
require '../includes/jadwal.php';
require '../includes/siswa_helper.php';

require_role('siswa', $base);

$siswa = get_siswa_by_user($conn, $_SESSION['id_user']);
$pendaftaran = $siswa ? get_pendaftaran_aktif($conn, $siswa['id_siswa'], $tahun_ajaran) : null;

$daftar_jurusan = [];
$res_jurusan = mysqli_query($conn, 'SELECT id_jurusan, kode_jurusan, nama_jurusan, kuota FROM jurusan ORDER BY id_jurusan');
while ($row = mysqli_fetch_assoc($res_jurusan)) {
	$daftar_jurusan[] = $row;
}

$data = [
	'nisn'          => $siswa['nisn'] ?? '',
	'nama_lengkap'  => $siswa['nama_lengkap'] ?? $_SESSION['nama'],
	'jenis_kelamin' => $siswa['jenis_kelamin'] ?? 'L',
	'tempat_lahir'  => $siswa['tempat_lahir'] ?? '',
	'tanggal_lahir' => $siswa['tanggal_lahir'] ?? '',
	'asal_sekolah'  => $siswa['asal_sekolah'] ?? '',
	'no_hp'         => $siswa['no_hp'] ?? '',
	'alamat'        => $siswa['alamat'] ?? '',
	'id_jurusan'    => $pendaftaran['id_jurusan'] ?? '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$data['nisn']          = trim($_POST['nisn'] ?? '');
	$data['nama_lengkap']  = trim($_POST['nama_lengkap'] ?? '');
	$data['jenis_kelamin'] = $_POST['jenis_kelamin'] ?? '';
	$data['tempat_lahir']  = trim($_POST['tempat_lahir'] ?? '');
	$data['tanggal_lahir'] = trim($_POST['tanggal_lahir'] ?? '');
	$data['asal_sekolah']  = trim($_POST['asal_sekolah'] ?? '');
	$data['no_hp']         = trim($_POST['no_hp'] ?? '');
	$data['alamat']        = trim($_POST['alamat'] ?? '');
	$data['id_jurusan']    = (int) ($_POST['id_jurusan'] ?? 0);

	if ($data['nisn'] === '') {
		$errors['nisn'] = 'Isi NISN.';
	} elseif (strlen($data['nisn']) > 20) {
		$errors['nisn'] = 'NISN maksimal 20 karakter.';
	} else {
		if ($siswa) {
			$stmt = mysqli_prepare($conn, 'SELECT id_siswa FROM siswa WHERE nisn = ? AND id_siswa != ?');
			mysqli_stmt_bind_param($stmt, 'si', $data['nisn'], $siswa['id_siswa']);
		} else {
			$stmt = mysqli_prepare($conn, 'SELECT id_siswa FROM siswa WHERE nisn = ?');
			mysqli_stmt_bind_param($stmt, 's', $data['nisn']);
		}
		mysqli_stmt_execute($stmt);
		mysqli_stmt_store_result($stmt);
		if (mysqli_stmt_num_rows($stmt) > 0) {
			$errors['nisn'] = 'NISN ini sudah dipakai pendaftar lain.';
		}
		mysqli_stmt_close($stmt);
	}

	if ($data['nama_lengkap'] === '') {
		$errors['nama_lengkap'] = 'Isi nama lengkap.';
	}

	if (!in_array($data['jenis_kelamin'], ['L', 'P'], true)) {
		$errors['jenis_kelamin'] = 'Pilih jenis kelamin.';
	}

	if ($data['tempat_lahir'] === '') {
		$errors['tempat_lahir'] = 'Isi tempat lahir.';
	}

	if ($data['tanggal_lahir'] === '') {
		$errors['tanggal_lahir'] = 'Isi tanggal lahir.';
	}

	if ($data['asal_sekolah'] === '') {
		$errors['asal_sekolah'] = 'Isi asal sekolah.';
	}

	if ($data['no_hp'] === '') {
		$errors['no_hp'] = 'Isi nomor HP.';
	}

	if ($data['alamat'] === '') {
		$errors['alamat'] = 'Isi alamat lengkap.';
	}

	$jurusan_valid = false;
	foreach ($daftar_jurusan as $j) {
		if ((int) $j['id_jurusan'] === $data['id_jurusan']) {
			$jurusan_valid = true;
			break;
		}
	}
	if (!$jurusan_valid) {
		$errors['id_jurusan'] = 'Pilih salah satu jurusan.';
	}

	if (empty($errors)) {
		if ($siswa) {
			$sql = 'UPDATE siswa
					SET nisn = ?, nama_lengkap = ?, jenis_kelamin = ?, tempat_lahir = ?,
					    tanggal_lahir = ?, alamat = ?, asal_sekolah = ?, no_hp = ?
					WHERE id_siswa = ?';
			$stmt = mysqli_prepare($conn, $sql);
			mysqli_stmt_bind_param(
				$stmt,
				'ssssssssi',
				$data['nisn'],
				$data['nama_lengkap'],
				$data['jenis_kelamin'],
				$data['tempat_lahir'],
				$data['tanggal_lahir'],
				$data['alamat'],
				$data['asal_sekolah'],
				$data['no_hp'],
				$siswa['id_siswa']
			);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			$id_siswa = $siswa['id_siswa'];
		} else {
			$sql = 'INSERT INTO siswa (id_user, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, asal_sekolah, no_hp)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
			$stmt = mysqli_prepare($conn, $sql);
			mysqli_stmt_bind_param(
				$stmt,
				'issssssss',
				$_SESSION['id_user'],
				$data['nisn'],
				$data['nama_lengkap'],
				$data['jenis_kelamin'],
				$data['tempat_lahir'],
				$data['tanggal_lahir'],
				$data['alamat'],
				$data['asal_sekolah'],
				$data['no_hp']
			);
			mysqli_stmt_execute($stmt);
			$id_siswa = mysqli_insert_id($conn);
			mysqli_stmt_close($stmt);
		}

		if ($pendaftaran) {
			$stmt = mysqli_prepare($conn, 'UPDATE pendaftaran SET id_jurusan = ? WHERE id_pendaftaran = ?');
			mysqli_stmt_bind_param($stmt, 'ii', $data['id_jurusan'], $pendaftaran['id_pendaftaran']);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			set_flash('success', 'Biodata dan pilihan jurusan berhasil diperbarui.');
			header('Location: dashboard.php');
			exit;
		} else {
			$stmt = mysqli_prepare($conn, 'INSERT INTO pendaftaran (id_siswa, id_jurusan, tahun_ajaran) VALUES (?, ?, ?)');
			mysqli_stmt_bind_param($stmt, 'iis', $id_siswa, $data['id_jurusan'], $tahun_ajaran);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			set_flash('success', 'Biodata dan jurusan tersimpan. Lanjutkan dengan mengunggah pas foto.');
			header('Location: upload_foto.php');
			exit;
		}
	}
}

function invalid($errors, $field)
{
	return isset($errors[$field]) ? 'is-invalid' : '';
}

$page_title = 'Biodata & Jurusan';
$active = '';
require '../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
		<div>
			<p class="text-secondary mb-1">Pendaftaran PPDB <?= e($tahun_ajaran) ?></p>
			<h1 class="mb-0">Biodata &amp; Pilihan Jurusan</h1>
		</div>
		<a class="btn btn-outline-dark" href="dashboard.php">Kembali ke Dashboard</a>
	</div>

	<div class="panel p-4">
		<form method="post" action="pendaftaran.php" novalidate>
			<div class="row g-3">
				<div class="col-md-6">
					<label for="nisn" class="form-label">NISN</label>
					<input type="text" class="form-control <?= invalid($errors, 'nisn') ?>" id="nisn" name="nisn"
					       value="<?= e($data['nisn']) ?>" maxlength="20" required>
					<div class="invalid-feedback"><?= $errors['nisn'] ?? '' ?></div>
				</div>
				<div class="col-md-6">
					<label for="nama_lengkap" class="form-label">Nama lengkap</label>
					<input type="text" class="form-control <?= invalid($errors, 'nama_lengkap') ?>" id="nama_lengkap" name="nama_lengkap"
					       value="<?= e($data['nama_lengkap']) ?>" maxlength="100" required>
					<div class="invalid-feedback"><?= $errors['nama_lengkap'] ?? '' ?></div>
				</div>

				<div class="col-md-4">
					<label class="form-label d-block">Jenis kelamin</label>
					<div class="form-check form-check-inline mt-2">
						<input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_l" value="L"
						       <?= $data['jenis_kelamin'] === 'L' ? 'checked' : '' ?>>
						<label class="form-check-label" for="jk_l">Laki-laki</label>
					</div>
					<div class="form-check form-check-inline mt-2">
						<input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_p" value="P"
						       <?= $data['jenis_kelamin'] === 'P' ? 'checked' : '' ?>>
						<label class="form-check-label" for="jk_p">Perempuan</label>
					</div>
					<?php if (isset($errors['jenis_kelamin'])): ?>
						<div class="text-danger small mt-1"><?= e($errors['jenis_kelamin']) ?></div>
					<?php endif; ?>
				</div>
				<div class="col-md-4">
					<label for="tempat_lahir" class="form-label">Tempat lahir</label>
					<input type="text" class="form-control <?= invalid($errors, 'tempat_lahir') ?>" id="tempat_lahir" name="tempat_lahir"
					       value="<?= e($data['tempat_lahir']) ?>" maxlength="50" required>
					<div class="invalid-feedback"><?= $errors['tempat_lahir'] ?? '' ?></div>
				</div>
				<div class="col-md-4">
					<label for="tanggal_lahir" class="form-label">Tanggal lahir</label>
					<input type="date" class="form-control <?= invalid($errors, 'tanggal_lahir') ?>" id="tanggal_lahir" name="tanggal_lahir"
					       value="<?= e($data['tanggal_lahir']) ?>" required>
					<div class="invalid-feedback"><?= $errors['tanggal_lahir'] ?? '' ?></div>
				</div>

				<div class="col-md-6">
					<label for="asal_sekolah" class="form-label">Asal sekolah</label>
					<input type="text" class="form-control <?= invalid($errors, 'asal_sekolah') ?>" id="asal_sekolah" name="asal_sekolah"
					       value="<?= e($data['asal_sekolah']) ?>" maxlength="100" required>
					<div class="invalid-feedback"><?= $errors['asal_sekolah'] ?? '' ?></div>
				</div>
				<div class="col-md-6">
					<label for="no_hp" class="form-label">Nomor HP</label>
					<input type="text" class="form-control <?= invalid($errors, 'no_hp') ?>" id="no_hp" name="no_hp"
					       value="<?= e($data['no_hp']) ?>" maxlength="20" required>
					<div class="invalid-feedback"><?= $errors['no_hp'] ?? '' ?></div>
				</div>

				<div class="col-12">
					<label for="alamat" class="form-label">Alamat lengkap</label>
					<textarea class="form-control <?= invalid($errors, 'alamat') ?>" id="alamat" name="alamat" rows="3" required><?= e($data['alamat']) ?></textarea>
					<div class="invalid-feedback"><?= $errors['alamat'] ?? '' ?></div>
				</div>

				<div class="col-md-6">
					<label for="id_jurusan" class="form-label">Jurusan pilihan</label>
					<select class="form-select <?= invalid($errors, 'id_jurusan') ?>" id="id_jurusan" name="id_jurusan" required>
						<option value="">-- Pilih jurusan --</option>
						<?php foreach ($daftar_jurusan as $j): ?>
							<option value="<?= (int) $j['id_jurusan'] ?>" <?= (int) $data['id_jurusan'] === (int) $j['id_jurusan'] ? 'selected' : '' ?>>
								<?= e($j['kode_jurusan'] . ' - ' . $j['nama_jurusan'] . ' (Kuota ' . $j['kuota'] . ')') ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="invalid-feedback"><?= $errors['id_jurusan'] ?? '' ?></div>
				</div>
			</div>

			<div class="d-flex gap-2 mt-4">
				<button type="submit" class="btn btn-papan">Simpan Data</button>
				<a class="btn btn-outline-dark" href="dashboard.php">Batal</a>
			</div>
		</form>
	</div>
</main>

<?php require '../includes/footer.php'; ?>
