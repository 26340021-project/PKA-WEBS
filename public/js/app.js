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

    document.querySelectorAll('[data-photo-position-x], [data-photo-position-y]').forEach((slider) => {
        const form = slider.closest('form');
        const preview = form?.querySelector('[data-photo-position-preview]');
        const updatePosition = () => {
            const x = form?.querySelector('[data-photo-position-x]')?.value || '50';
            const y = form?.querySelector('[data-photo-position-y]')?.value || '50';
            if (preview) preview.style.objectPosition = `${x}% ${y}%`;
            const output = slider.parentElement?.querySelector('output');
            if (output) output.value = `${slider.value}%`;
        };
        slider.addEventListener('input', updatePosition);
        updatePosition();
    });

    document.querySelectorAll('[data-photo-position-file]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const preview = input.closest('form')?.querySelector('[data-photo-position-preview]');
            if (!file || !preview || !file.type.startsWith('image/')) return;
            if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
            const objectUrl = URL.createObjectURL(file);
            preview.dataset.objectUrl = objectUrl;
            preview.src = objectUrl;
            preview.style.display = '';
        });
    });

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

    if (document.body.classList.contains('candidate-app-shell')) {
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
            if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-async-upload')) return;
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
        form.addEventListener('submit', (event) => {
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
            xhr.send(new FormData(form));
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
