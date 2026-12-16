(() => {
    // 1. Modal preview gambar untuk bukti pelapor & bukti penyelesaian admin
    const modalEl = document.getElementById('imagePreviewModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const previewModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        const modalImg = modalEl.querySelector('[data-modal-image]');
        const modalTitle = modalEl.querySelector('[data-modal-title]');
        const modalDownload = modalEl.querySelector('[data-modal-download]');

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-preview-image]');
            if (!trigger) {
                return;
            }
            event.preventDefault();
            if (modalImg) {
                modalImg.src = trigger.getAttribute('data-preview-image') || '';
                modalImg.alt = trigger.getAttribute('data-preview-title') || 'Bukti foto';
            }
            if (modalTitle) {
                modalTitle.textContent = trigger.getAttribute('data-preview-title') || 'Pratinjau Bukti Foto';
            }
            if (modalDownload) {
                modalDownload.href = trigger.getAttribute('data-download-url') || trigger.getAttribute('data-preview-image') || '#';
            }
            previewModal.show();
        });
    }

    // 2. Toggle lihat/sembunyikan password
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-toggle-password]');
        if (!btn) {
            return;
        }
        const targetId = btn.getAttribute('data-toggle-password');
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) {
            return;
        }
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    });

    // 3. Dropzone upload file & pratinjau file terpilih
    document.querySelectorAll('[data-file-dropzone]').forEach((zone) => {
        const input = zone.querySelector('input[type="file"]');
        const listEl = zone.querySelector('[data-file-list]');
        if (!input || !listEl) {
            return;
        }

        const renderFiles = () => {
            listEl.innerHTML = '';
            const files = Array.from(input.files || []);
            if (files.length === 0) {
                return;
            }
            files.forEach((file) => {
                const item = document.createElement('div');
                item.className = 'dropzone-file-item';
                const icon = document.createElement('i');
                icon.className = file.type.startsWith('image/') ? 'bi bi-file-earmark-image text-primary' : 'bi bi-file-earmark-pdf text-danger';
                const name = document.createElement('span');
                name.className = 'text-truncate flex-grow-1 small fw-semibold';
                name.textContent = file.name;
                const size = document.createElement('span');
                size.className = 'small text-secondary flex-shrink-0';
                size.textContent = `${Math.max(1, Math.round(file.size / 1024))} KB`;
                item.append(icon, name, size);
                listEl.appendChild(item);
            });
        };

        input.addEventListener('change', renderFiles);

        ['dragenter', 'dragover'].forEach((evt) => {
            zone.addEventListener(evt, (e) => {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            zone.addEventListener(evt, (e) => {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', (e) => {
            const dropped = e.dataTransfer ? e.dataTransfer.files : null;
            if (!dropped || dropped.length === 0) {
                return;
            }
            try {
                const dt = new DataTransfer();
                const maxFiles = input.hasAttribute('multiple') ? 5 : 1;
                Array.from(dropped).slice(0, maxFiles).forEach((f) => dt.items.add(f));
                input.files = dt.files;
                renderFiles();
            } catch {
                // Browser fallback: tetap gunakan klik pilih file standar
            }
        });
    });

    // 4. Penghitung karakter deskripsi
    document.querySelectorAll('[data-char-counter]').forEach((el) => {
        const targetId = el.getAttribute('data-char-counter');
        const textarea = targetId ? document.getElementById(targetId) : null;
        if (!textarea) {
            return;
        }
        const update = () => {
            el.textContent = `${textarea.value.length} karakter`;
        };
        textarea.addEventListener('input', update);
        update();
    });

    // 5. Indikator kecocokan konfirmasi password di halaman daftar
    const confirmInput = document.querySelector('[data-password-confirm-target]');
    const sourceId = confirmInput ? confirmInput.getAttribute('data-password-confirm-target') : null;
    const sourceInput = sourceId ? document.getElementById(sourceId) : null;
    const feedbackEl = document.querySelector('[data-password-match-feedback]');
    if (confirmInput && sourceInput && feedbackEl) {
        const syncMatch = () => {
            if (!confirmInput.value) {
                feedbackEl.textContent = '';
                feedbackEl.className = 'form-text';
                return;
            }
            if (confirmInput.value === sourceInput.value) {
                feedbackEl.textContent = 'Konfirmasi password cocok.';
                feedbackEl.className = 'form-text text-success fw-semibold';
            } else {
                feedbackEl.textContent = 'Konfirmasi password belum cocok.';
                feedbackEl.className = 'form-text text-danger fw-semibold';
            }
        };
        sourceInput.addEventListener('input', syncMatch);
        confirmInput.addEventListener('input', syncMatch);
    }
})();
