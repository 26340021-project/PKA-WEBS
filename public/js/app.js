document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');

    if (menuToggle && menu) {
        menuToggle.addEventListener('click', () => {
            const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!expanded));
            menu.classList.toggle('is-open', !expanded);
        });
    }

    const revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const passwordInput = document.getElementById(toggle.getAttribute('aria-controls'));
        const label = toggle.querySelector('[data-password-toggle-label]');

        if (!passwordInput || !label) return;

        toggle.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', String(!isVisible));
            const actionLabel = isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi';
            toggle.setAttribute('aria-label', actionLabel);
            toggle.setAttribute('title', actionLabel);
            label.textContent = actionLabel;
        });
    });

    const photoCropEditor = document.querySelector('[data-photo-crop]');
    const photoCropImage = photoCropEditor?.querySelector('[data-photo-crop-image]');
    const photoCropStage = photoCropEditor?.querySelector('[data-photo-crop-stage]');
    const photoZoomControl = photoCropEditor?.querySelector('[data-photo-zoom]');
    let renderPhotoCrop = () => {};
    let createPhotoCropBlob = async () => null;

    if (photoCropEditor && photoCropImage && photoCropStage && photoZoomControl) {
        const xControl = photoCropEditor.querySelector('[data-photo-position-x]');
        const yControl = photoCropEditor.querySelector('[data-photo-position-y]');
        const emptyState = photoCropEditor.querySelector('[data-photo-crop-empty]');
        const zoomOutput = photoCropEditor.querySelector('[data-photo-zoom-output]');
        const cropControls = photoCropEditor.querySelectorAll('input[type="range"], button[data-photo-zoom-in], button[data-photo-zoom-out], button[data-photo-crop-reset]');
        let dragOrigin = null;

        const markCropChanged = () => {
            photoCropEditor.dataset.dirty = 'true';
            photoCropEditor.dataset.cropAdjusted = 'true';
        };

        renderPhotoCrop = () => {
            const imageReady = photoCropImage.complete && photoCropImage.naturalWidth > 0;
            if (emptyState) emptyState.hidden = imageReady;
            photoCropImage.hidden = !imageReady;
            cropControls.forEach((control) => {
                control.disabled = !imageReady;
            });

            if (!imageReady) return;

            const frameWidth = photoCropStage.clientWidth;
            const frameHeight = photoCropStage.clientHeight;
            if (!frameWidth || !frameHeight) return;

            const zoom = Number(photoZoomControl.value) / 100;
            const x = Number(xControl?.value || 50) / 100;
            const y = Number(yControl?.value || 50) / 100;
            const coverScale = Math.max(frameWidth / photoCropImage.naturalWidth, frameHeight / photoCropImage.naturalHeight);
            const imageWidth = photoCropImage.naturalWidth * coverScale * zoom;
            const imageHeight = photoCropImage.naturalHeight * coverScale * zoom;
            photoCropImage.style.width = `${imageWidth}px`;
            photoCropImage.style.height = `${imageHeight}px`;
            photoCropImage.style.left = `${(frameWidth - imageWidth) * x}px`;
            photoCropImage.style.top = `${(frameHeight - imageHeight) * y}px`;

            if (zoomOutput) zoomOutput.value = `${zoom.toFixed(1)}×`;
            photoCropStage.setAttribute('aria-valuetext', `Zoom ${zoom.toFixed(1)} kali, posisi ${Math.round(x * 100)} persen horizontal dan ${Math.round(y * 100)} persen vertikal`);
            photoCropStage.style.cursor = zoom > 1 || imageWidth > frameWidth || imageHeight > frameHeight ? 'grab' : 'default';
        };

        createPhotoCropBlob = async () => {
            if (!photoCropImage.complete || !photoCropImage.naturalWidth) {
                await new Promise((resolve, reject) => {
                    photoCropImage.addEventListener('load', resolve, { once: true });
                    photoCropImage.addEventListener('error', reject, { once: true });
                });
            }
            if (photoCropImage.naturalWidth * photoCropImage.naturalHeight > 40000000) {
                throw new Error('Resolusi foto terlalu besar untuk diproses. Silakan pilih foto dengan ukuran lebih kecil.');
            }

            const frameWidth = photoCropStage.clientWidth;
            const frameHeight = photoCropStage.clientHeight;
            const zoom = Number(photoZoomControl.value) / 100;
            const coverScale = Math.max(frameWidth / photoCropImage.naturalWidth, frameHeight / photoCropImage.naturalHeight) * zoom;
            const sourceWidth = frameWidth / coverScale;
            const sourceHeight = frameHeight / coverScale;
            const sourceX = (photoCropImage.naturalWidth - sourceWidth) * (Number(xControl?.value || 50) / 100);
            const sourceY = (photoCropImage.naturalHeight - sourceHeight) * (Number(yControl?.value || 50) / 100);
            const dimension = 1024;
            const canvas = document.createElement('canvas');
            canvas.width = dimension;
            canvas.height = dimension;
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Pratinjau crop tidak dapat diproses di perangkat ini.');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, dimension, dimension);
            context.drawImage(
                photoCropImage,
                Math.max(0, sourceX),
                Math.max(0, sourceY),
                Math.min(sourceWidth, photoCropImage.naturalWidth),
                Math.min(sourceHeight, photoCropImage.naturalHeight),
                0,
                0,
                dimension,
                dimension,
            );

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            if (!blob) throw new Error('Foto gagal dipotong. Coba pilih gambar lain.');

            return blob;
        };

        photoCropImage.addEventListener('load', renderPhotoCrop);
        photoCropImage.addEventListener('error', () => {
            if (emptyState) {
                emptyState.hidden = false;
                emptyState.querySelector('small').textContent = 'Foto tidak dapat dimuat. Pilih gambar lain.';
            }
            photoCropImage.hidden = true;
        });

        [xControl, yControl, photoZoomControl].filter(Boolean).forEach((control) => {
            control.addEventListener('input', () => {
                markCropChanged();
                renderPhotoCrop();
            });
        });

        photoCropStage.addEventListener('pointerdown', (event) => {
            if (!photoCropImage.complete || !photoCropImage.naturalWidth || event.button !== 0) return;
            event.preventDefault();
            photoCropStage.setPointerCapture(event.pointerId);
            dragOrigin = {
                pointerId: event.pointerId,
                x: event.clientX,
                y: event.clientY,
                positionX: Number(xControl?.value || 50),
                positionY: Number(yControl?.value || 50),
                overflowX: Math.max(0, photoCropImage.clientWidth - photoCropStage.clientWidth),
                overflowY: Math.max(0, photoCropImage.clientHeight - photoCropStage.clientHeight),
            };
            photoCropStage.style.cursor = 'grabbing';
        });
        photoCropStage.addEventListener('pointermove', (event) => {
            if (!dragOrigin || dragOrigin.pointerId !== event.pointerId) return;
            const nextX = dragOrigin.overflowX > 0
                ? dragOrigin.positionX - (event.clientX - dragOrigin.x) / dragOrigin.overflowX * 100
                : dragOrigin.positionX;
            const nextY = dragOrigin.overflowY > 0
                ? dragOrigin.positionY - (event.clientY - dragOrigin.y) / dragOrigin.overflowY * 100
                : dragOrigin.positionY;
            if (xControl) xControl.value = String(Math.max(0, Math.min(100, nextX)));
            if (yControl) yControl.value = String(Math.max(0, Math.min(100, nextY)));
            markCropChanged();
            renderPhotoCrop();
        });
        const endPhotoDrag = (event) => {
            if (!dragOrigin || dragOrigin.pointerId !== event.pointerId) return;
            dragOrigin = null;
            renderPhotoCrop();
        };
        photoCropStage.addEventListener('pointerup', endPhotoDrag);
        photoCropStage.addEventListener('pointercancel', endPhotoDrag);
        photoCropEditor.querySelector('[data-photo-zoom-in]')?.addEventListener('click', () => {
            photoZoomControl.value = String(Math.min(300, Number(photoZoomControl.value) + 10));
            photoZoomControl.dispatchEvent(new Event('input', { bubbles: true }));
        });
        photoCropEditor.querySelector('[data-photo-zoom-out]')?.addEventListener('click', () => {
            photoZoomControl.value = String(Math.max(100, Number(photoZoomControl.value) - 10));
            photoZoomControl.dispatchEvent(new Event('input', { bubbles: true }));
        });
        photoCropEditor.querySelector('[data-photo-crop-reset]')?.addEventListener('click', () => {
            if (xControl) xControl.value = '50';
            if (yControl) yControl.value = '50';
            photoZoomControl.value = '100';
            markCropChanged();
            renderPhotoCrop();
        });

        if ('ResizeObserver' in window) {
            new ResizeObserver(renderPhotoCrop).observe(photoCropStage);
        } else {
            window.addEventListener('resize', renderPhotoCrop);
        }
        renderPhotoCrop();
    }

    document.querySelectorAll('[data-photo-position-x], [data-photo-position-y]').forEach((slider) => {
        const form = slider.closest('form');
        const preview = form?.querySelector('[data-photo-position-preview]');
        const updatePosition = () => {
            const x = form?.querySelector('[data-photo-position-x]')?.value || '50';
            const y = form?.querySelector('[data-photo-position-y]')?.value || '50';
            if (preview) preview.style.objectPosition = `${x}% ${y}%`;
            const output = slider.parentElement?.querySelector('output');
            if (output) output.value = `${slider.value}%`;
            renderPhotoCrop();
        };
        slider.addEventListener('input', updatePosition);
        updatePosition();
    });

    document.querySelectorAll('[data-photo-position-file]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const preview = input.closest('form')?.querySelector('[data-photo-position-preview]');
            const fallbackPreview = input.closest('form')?.querySelector('[data-photo-position-fallback]');
            const editor = input.closest('form')?.querySelector('[data-photo-crop]');
            const cropImage = editor?.querySelector('[data-photo-crop-image]');
            if (!file) {
                input.setCustomValidity('');
                if (preview?.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
                if (preview?.dataset.originalSrc) {
                    preview.src = preview.dataset.originalSrc;
                    preview.style.display = '';
                } else if (preview) {
                    preview.removeAttribute('src');
                    preview.style.display = 'none';
                }
                if (fallbackPreview) fallbackPreview.style.display = preview?.dataset.originalSrc ? 'none' : '';
                if (cropImage?.dataset.objectUrl) URL.revokeObjectURL(cropImage.dataset.objectUrl);
                if (cropImage?.dataset.originalSrc) {
                    cropImage.src = cropImage.dataset.originalSrc;
                    cropImage.hidden = false;
                } else if (cropImage) {
                    cropImage.removeAttribute('src');
                    cropImage.hidden = true;
                }
                if (editor) editor.dataset.dirty = 'false';
                renderPhotoCrop();
                return;
            }
            if (!file.type.startsWith('image/')) return;
            if (file.size > 3 * 1024 * 1024) {
                input.setCustomValidity('Ukuran foto maksimal 3 MB.');
                input.reportValidity();
                return;
            }
            input.setCustomValidity('');
            const priorObjectUrl = cropImage?.dataset.objectUrl || preview?.dataset.objectUrl;
            if (priorObjectUrl) URL.revokeObjectURL(priorObjectUrl);
            const objectUrl = URL.createObjectURL(file);
            if (preview) {
                preview.dataset.objectUrl = objectUrl;
                preview.src = objectUrl;
                preview.style.display = '';
            }
            if (fallbackPreview) fallbackPreview.style.display = 'none';
            if (cropImage && editor) {
                cropImage.dataset.objectUrl = objectUrl;
                cropImage.src = objectUrl;
                cropImage.hidden = false;
                const emptyState = editor.querySelector('[data-photo-crop-empty]');
                if (emptyState) emptyState.hidden = true;
                const xControl = editor.querySelector('[data-photo-position-x]');
                const yControl = editor.querySelector('[data-photo-position-y]');
                const zoomControl = editor.querySelector('[data-photo-zoom]');
                if (xControl) xControl.value = '50';
                if (yControl) yControl.value = '50';
                if (zoomControl) zoomControl.value = '100';
                editor.dataset.dirty = 'true';
                editor.dataset.cropAdjusted = 'false';
                renderPhotoCrop();
            }
        });
    });

    const deleteVerification = document.querySelector('[data-delete-verification]');
    const deletePassword = deleteVerification?.querySelector('[data-delete-password]');
    const deleteCheckboxes = document.querySelectorAll('[data-candidate-remove]');
    const syncDeleteVerification = () => {
        if (!deleteVerification || !deletePassword) return;

        const deletionSelected = Array.from(deleteCheckboxes).some((checkbox) => {
            const replacement = checkbox.closest('.form-field')?.querySelector('input[type="file"]');
            return checkbox.checked && !replacement?.files.length;
        });
        deleteVerification.open = deletionSelected;
        deletePassword.required = deletionSelected;
        if (!deletionSelected) deletePassword.value = '';
    };

    deleteCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', syncDeleteVerification);
        checkbox.closest('.form-field')?.querySelector('input[type="file"]')?.addEventListener('change', syncDeleteVerification);
    });
    syncDeleteVerification();

    document.querySelectorAll('[data-candidate-email-open]').forEach((link) => {
        link.addEventListener('click', () => {
            const feedback = link.closest('.hrd-contact-actions')?.querySelector('[data-candidate-email-feedback]');
            if (feedback) {
                feedback.textContent = 'Membuka penyusunan email. Pesan belum terkirim sampai Anda menekan tombol Kirim di aplikasi email.';
            }
        });
    });

    document.querySelectorAll('[data-copy-candidate-email]').forEach((button) => {
        button.addEventListener('click', async () => {
            const email = button.dataset.copyCandidateEmail;
            const feedback = button.closest('.hrd-contact-actions')?.querySelector('[data-candidate-email-feedback]');
            if (!email || !feedback) return;

            try {
                if (!navigator.clipboard?.writeText) throw new Error('Clipboard API is unavailable.');
                await navigator.clipboard.writeText(email);
                feedback.textContent = 'Alamat email berhasil disalin.';
            } catch {
                feedback.textContent = `Salin alamat email ini secara manual: ${email}`;
            }
        });
    });

    const candidateLoading = document.querySelector('[data-candidate-loading]');
    const loadingLabel = candidateLoading?.querySelector('[data-candidate-loading-label]');
    const loadingCaption = candidateLoading?.querySelector('[data-candidate-loading-caption]');
    const loadingProgress = candidateLoading?.querySelector('[data-candidate-loading-progress]');
    let loadingTimeout;

    const showCandidateLoading = (label, caption = 'Mohon tunggu sebentar') => {
        if (!candidateLoading) return;
        if (loadingLabel) loadingLabel.textContent = label;
        if (loadingCaption) loadingCaption.textContent = caption;
        if (loadingProgress) {
            loadingProgress.style.width = '';
            loadingProgress.parentElement?.classList.remove('has-progress');
        }
        candidateLoading.hidden = false;
        candidateLoading.setAttribute('aria-hidden', 'false');
        document.body.setAttribute('aria-busy', 'true');
    };

    const hideCandidateLoading = () => {
        if (!candidateLoading) return;
        candidateLoading.hidden = true;
        candidateLoading.setAttribute('aria-hidden', 'true');
        document.body.removeAttribute('aria-busy');
        window.clearTimeout(loadingTimeout);
    };

    if (document.body.classList.contains('candidate-app-shell') || document.body.classList.contains('employee-app-shell')) {
        document.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const link = event.target.closest('a[href]');
            if (!link || link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-loading')) return;

            const destination = new URL(link.href, window.location.href);
            if (destination.origin !== window.location.origin || !['http:', 'https:'].includes(destination.protocol)) return;
            if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;
            if (destination.pathname === window.location.pathname && destination.search === window.location.search) return;

            showCandidateLoading('Membuka halaman...', 'Menyiapkan informasi untukmu');
            loadingTimeout = window.setTimeout(hideCandidateLoading, 20000);
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-async-upload') || form.hasAttribute('data-no-loading')) return;
            if (form.method.toLowerCase() === 'get') return;

            showCandidateLoading('Mengirim permintaan...', 'Menyimpan perubahan dengan aman');
            loadingTimeout = window.setTimeout(hideCandidateLoading, 20000);
        });

        window.addEventListener('pageshow', hideCandidateLoading);
    }

    const consentNotice = document.querySelector('[data-privacy-consent-notice]');
    const consentToggle = consentNotice?.querySelector('[data-privacy-consent-toggle]');
    const consentFeedback = consentNotice?.querySelector('[data-privacy-consent-feedback]');
    if (consentNotice && consentToggle && consentFeedback) {
        const profileForm = consentNotice.closest('form');
        let consentSaved = false;

        consentToggle.addEventListener('change', async () => {
            if (!consentToggle.checked || consentToggle.disabled || consentSaved) return;

            const submitButton = profileForm?.querySelector('button[type="submit"]');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const version = profileForm?.querySelector('[name="privacy_notice_version"]')?.value;
            if (!csrfToken || !version) {
                consentFeedback.textContent = 'Persetujuan belum dapat disimpan. Muat ulang halaman dan coba lagi.';
                consentFeedback.classList.add('is-error');
                consentToggle.checked = false;
                return;
            }

            consentToggle.disabled = true;
            consentToggle.setAttribute('aria-busy', 'true');
            if (submitButton) submitButton.disabled = true;
            consentFeedback.classList.remove('is-error');
            consentFeedback.textContent = 'Menyimpan persetujuan…';

            try {
                const response = await fetch(consentNotice.dataset.privacyConsentUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        privacy_consent: '1',
                        privacy_notice_version: version,
                    }),
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Persetujuan belum dapat disimpan.');

                const confirmation = document.createElement('p');
                confirmation.className = 'privacy-consent-success';
                confirmation.setAttribute('role', 'status');
                confirmation.textContent = result.message;
                consentNotice.after(confirmation);
                consentSaved = true;
                consentNotice.classList.add('is-consented');
                window.setTimeout(() => consentNotice.remove(), 400);
            } catch (error) {
                consentToggle.disabled = false;
                consentToggle.checked = false;
                consentFeedback.classList.add('is-error');
                consentFeedback.textContent = error instanceof Error
                    ? error.message
                    : 'Terjadi kesalahan saat menyimpan persetujuan.';
            } finally {
                consentToggle.disabled = false;
                consentToggle.removeAttribute('aria-busy');
                if (submitButton) submitButton.disabled = false;
            }
        });

        profileForm?.addEventListener('submit', (event) => {
            if (consentToggle.disabled) {
                event.preventDefault();
                consentFeedback.textContent = 'Tunggu sampai persetujuan selesai disimpan.';
            }
        });
    }

    document.querySelectorAll('form[data-async-upload]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (form.dataset.submitting === 'true') return;

            const consentToggle = form.querySelector('[data-privacy-consent-toggle]');
            if (consentToggle?.disabled) {
                const feedback = form.querySelector('[data-privacy-consent-feedback]');
                if (feedback) feedback.textContent = 'Tunggu sampai persetujuan selesai disimpan.';
                return;
            }

            const submitButton = form.querySelector('[data-profile-save-button]');
            const buttonText = submitButton?.textContent;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const xhr = new XMLHttpRequest();
            const progressContainer = loadingProgress?.parentElement;
            form.dataset.submitting = 'true';
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
            }
            showCandidateLoading('Mengunggah dan menyimpan...', 'Menyiapkan berkas');

            xhr.open(form.method.toUpperCase(), form.action);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            if (csrfToken) xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            xhr.timeout = 120000;

            xhr.upload.addEventListener('progress', (progressEvent) => {
                if (!progressEvent.lengthComputable || progressEvent.total <= 0) return;
                const percent = Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100));
                if (loadingLabel) loadingLabel.textContent = percent >= 100 ? 'Menyimpan profil...' : 'Mengunggah berkas...';
                if (loadingCaption) loadingCaption.textContent = percent >= 100 ? 'Berkas terkirim, menunggu penyimpanan' : `${percent}% terunggah`;
                if (loadingProgress && progressContainer) {
                    progressContainer.classList.add('has-progress');
                    loadingProgress.style.width = `${percent}%`;
                }
            });

            const restoreForm = () => {
                form.dataset.submitting = 'false';
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.removeAttribute('aria-busy');
                    if (buttonText) submitButton.textContent = buttonText;
                }
            };

            const showErrors = (messages) => {
                let alert = form.querySelector('[data-async-form-errors]');
                if (!alert) {
                    alert = document.createElement('div');
                    alert.className = 'form-alert';
                    alert.dataset.asyncFormErrors = '';
                    alert.setAttribute('role', 'alert');
                    form.prepend(alert);
                }
                alert.replaceChildren();
                messages.forEach((message) => {
                    const paragraph = document.createElement('p');
                    paragraph.textContent = message;
                    alert.append(paragraph);
                });
                alert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            };

            xhr.addEventListener('load', () => {
                let result = {};
                try {
                    result = xhr.responseText ? JSON.parse(xhr.responseText) : {};
                } catch {
                    result = {};
                }

                if (xhr.status >= 200 && xhr.status < 300 && result.message) {
                    if (loadingLabel) loadingLabel.textContent = 'Profil berhasil disimpan';
                    if (loadingCaption) loadingCaption.textContent = 'Memuat data terbaru...';
                    if (loadingProgress) loadingProgress.style.width = '100%';
                    window.setTimeout(() => window.location.assign(result.redirect || form.action), 450);
                    return;
                }

                const validationErrors = Object.values(result.errors || {}).flat();
                hideCandidateLoading();
                restoreForm();
                showErrors(validationErrors.length
                    ? validationErrors
                    : [result.message || 'Profil belum dapat disimpan. Periksa koneksi dan coba lagi.']);
            });

            xhr.addEventListener('error', () => {
                hideCandidateLoading();
                restoreForm();
                showErrors(['Koneksi terputus. Profil belum tersimpan; periksa koneksi lalu coba lagi.']);
            });
            xhr.addEventListener('timeout', () => {
                hideCandidateLoading();
                restoreForm();
                showErrors(['Proses penyimpanan terlalu lama. Periksa koneksi sebelum mencoba kembali.']);
            });

            const formData = new FormData(form);
            const cropEditor = form.querySelector('[data-photo-crop]');
            if (cropEditor?.dataset.dirty === 'true') {
                try {
                    if (loadingLabel) loadingLabel.textContent = 'Menyiapkan crop foto...';
                    const croppedPhoto = await createPhotoCropBlob();
                    if (!croppedPhoto) throw new Error('Foto belum dapat diproses. Silakan pilih ulang foto.');
                    formData.set('photo', croppedPhoto, 'candidate-photo.jpg');
                    formData.set('photo_position_x', '50');
                    formData.set('photo_position_y', '50');
                } catch (error) {
                    hideCandidateLoading();
                    restoreForm();
                    showErrors([error instanceof Error ? error.message : 'Foto gagal diproses. Silakan coba kembali.']);
                    return;
                }
            }
            xhr.send(formData);
        });
    });

    const faqWidget = document.querySelector('[data-faq-widget]');
    if (faqWidget) {
        const panel = faqWidget.querySelector('[data-faq-panel]') || document.getElementById('faq-chat-panel');
        const toggle = faqWidget.querySelector('[data-faq-toggle]');
        const close = faqWidget.querySelector('[data-faq-close]');
        const form = faqWidget.querySelector('[data-faq-form]');
        const input = faqWidget.querySelector('[data-faq-input]');
        const messages = faqWidget.querySelector('[data-faq-messages]');

        const addMessage = (text, sender) => {
            const message = document.createElement('p');
            message.className = `faq-chat-message is-${sender}`;
            message.textContent = text;
            messages.append(message);
            messages.scrollTop = messages.scrollHeight;
        };

        const getAnswer = (question) => {
            const text = question.toLocaleLowerCase('id');
            if (['melamar', 'lamaran', 'daftar', 'apply'].some((keyword) => text.includes(keyword))) {
                return 'Untuk melamar, buat akun kandidat, lengkapi profil, unggah CV PDF, lalu pilih posisi yang tersedia dan kirim lamaran melalui halaman detail lowongan.';
            }
            if (['cv', 'resume', 'dokumen', 'pdf', 'foto'].some((keyword) => text.includes(keyword))) {
                return 'CV harus berupa PDF dengan ukuran maksimal 5 MB. Foto profil opsional, berformat JPG, PNG, atau WebP, maksimal 3 MB.';
            }
            if (['status', 'proses', 'seleksi', 'interview', 'wawancara'].some((keyword) => text.includes(keyword))) {
                return 'Masuk ke akun kandidat dan buka Dashboard untuk melihat status lamaran. Jika status belum berubah, tim HRD masih meninjau lamaran Anda.';
            }
            if (['syarat', 'persyaratan', 'kualifikasi', 'skill', 'keahlian'].some((keyword) => text.includes(keyword))) {
                return 'Persyaratan berbeda untuk setiap posisi. Buka detail lowongan yang diminati untuk membaca kualifikasi, tanggung jawab, dan keahlian yang dibutuhkan.';
            }
            if (['lowongan', 'posisi', 'pekerjaan', 'job'].some((keyword) => text.includes(keyword))) {
                return 'Daftar posisi yang tersedia dapat dilihat di halaman Jelajahi lowongan. Gunakan pencarian untuk menemukan posisi berdasarkan kata kunci atau lokasi.';
            }
            if (['kontak', 'hrd', 'hubungi', 'email', 'bantuan'].some((keyword) => text.includes(keyword))) {
                return 'Untuk pertanyaan khusus yang tidak tercakup di sini, silakan hubungi tim HRD melalui email hrd.putrakusumaagung@gmail.com.';
            }

            return 'Maaf, saya belum menemukan jawaban untuk pertanyaan itu. Coba tanyakan tentang lowongan, cara melamar, CV, persyaratan, atau status seleksi. Untuk bantuan lanjutan, hubungi hrd.putrakusumaagung@gmail.com.';
        };

        const submitQuestion = (question) => {
            const trimmedQuestion = question.trim();
            if (!trimmedQuestion) return;

            addMessage(trimmedQuestion, 'user');
            window.setTimeout(() => addMessage(getAnswer(trimmedQuestion), 'bot'), 250);
        };

        if (panel && toggle && form && input && messages) {
            toggle.addEventListener('click', () => {
                panel.hidden = !panel.hidden;
                toggle.setAttribute('aria-expanded', String(!panel.hidden));
                if (!panel.hidden) input.focus();
            });
            close?.addEventListener('click', () => {
                panel.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            });
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitQuestion(input.value);
                input.value = '';
            });
            faqWidget.querySelectorAll('[data-faq-question]').forEach((question) => {
                question.addEventListener('click', () => submitQuestion(question.dataset.faqQuestion || ''));
            });
        }
    }

    const matchButton = document.querySelector('[data-match-button]');
    const matchResult = document.querySelector('[data-match-result]');
    if (!matchButton || !matchResult) return;

    matchButton.addEventListener('click', async () => {
        matchButton.disabled = true;
        matchButton.setAttribute('aria-busy', 'true');
        matchResult.classList.remove('is-error');
        matchResult.textContent = 'Menghitung kecocokan keahlian…';

        try {
            const response = await fetch(matchButton.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Kecocokan belum dapat dihitung.');

            matchResult.replaceChildren();
            const summary = document.createElement('strong');
            summary.textContent = `${result.match_percent}% cocok`;
            const description = document.createElement('span');
            description.textContent = ` — ${result.matched_skills.length} dari ${result.required_count} keahlian yang dicantumkan cocok.`;
            matchResult.append(summary, description);
            if (result.saved) {
                const saved = document.createElement('p');
                saved.textContent = 'Rekomendasi disimpan di akun Anda.';
                matchResult.append(saved);
            }

            if (result.matched_skills.length) {
                const skills = document.createElement('div');
                skills.className = 'match-skills';
                result.matched_skills.forEach((skill) => {
                    const item = document.createElement('span');
                    item.textContent = skill;
                    skills.append(item);
                });
                matchResult.append(skills);
            }
        } catch (error) {
            matchResult.classList.add('is-error');
            matchResult.textContent = error instanceof Error ? error.message : 'Terjadi kesalahan saat menghitung kecocokan.';
        } finally {
            matchButton.disabled = false;
            matchButton.removeAttribute('aria-busy');
        }
    });
});
