document.addEventListener('DOMContentLoaded', function () {
	const complaintForm = document.getElementById('complaintForm');
	if (complaintForm) {
		complaintForm.addEventListener('submit', function (e) {
			const judul = complaintForm.querySelector('[name="judul"]').value.trim();
			const deskripsi = complaintForm.querySelector('[name="deskripsi"]').value.trim();
			const fotoInput = complaintForm.querySelector('[name="foto"]');

			if (judul.length < 5) {
				alert('Judul pengaduan minimal 5 karakter.');
				e.preventDefault();
				return;
			}
			if (deskripsi.length < 10) {
				alert('Deskripsi pengaduan minimal 10 karakter.');
				e.preventDefault();
				return;
			}
			if (fotoInput && fotoInput.files.length > 0) {
				const file = fotoInput.files[0];
				const allowed = ['image/jpeg', 'image/png', 'image/webp'];
				if (!allowed.includes(file.type)) {
					alert('Format foto harus JPG, PNG, atau WEBP.');
					e.preventDefault();
					return;
				}
				if (file.size > 2 * 1024 * 1024) {
					alert('Ukuran foto maksimal 2 MB.');
					e.preventDefault();
					return;
				}
			}
		});
	}

	document.querySelectorAll('.js-confirm-delete').forEach(function (el) {
		el.addEventListener('click', function (e) {
			if (!confirm('Yakin ingin menghapus data ini?')) {
				e.preventDefault();
			}
		});
	});
});
