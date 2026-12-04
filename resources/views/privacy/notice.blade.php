@extends('layouts.app', ['title' => 'Pemberitahuan Privasi — Karier PT Putra Kusuma Agung'])

@section('content')
    <main class="privacy-policy-page">
        <div class="breadcrumb"><a href="{{ route('home') }}">Beranda</a><span>/</span><span>Pemberitahuan privasi</span></div>
        <article class="privacy-policy-card">
            <span class="section-kicker">PRIVASI KANDIDAT · VERSI {{ \App\Models\CandidateProfile::PRIVACY_NOTICE_VERSION }}</span>
            <h1>Pemberitahuan pemrosesan data pribadi</h1>
            <p>PT Putra Kusuma Agung bertindak sebagai pengendali data untuk data yang dikirim melalui portal karier ini. Pemberitahuan ini menjelaskan penggunaan data dalam rekrutmen dan tidak menggantikan penilaian hukum khusus atas situasi perusahaan.</p>

            <h2>Tujuan dan dasar pemrosesan</h2>
            <p>Data digunakan untuk membuat dan mengelola akun, menerima dan menilai lamaran, menghubungi kandidat, mengelola tahapan seleksi, serta memenuhi kewajiban hukum dan menyelesaikan sengketa. Dasar pemrosesan ditentukan sesuai tujuan berdasarkan UU No. 27 Tahun 2022; persetujuan eksplisit diminta sebelum kandidat mengirim biodata tambahan dan berkas melalui formulir profil. Persetujuan tidak dianggap sebagai satu-satunya dasar untuk setiap pemrosesan.</p>

            <h2>Data yang dapat diproses</h2>
            <p>Data akun dan kontak; biodata yang kandidat isi; pendidikan dan pengalaman kerja; foto, CV, KTP, ijazah, sertifikat dan dokumen lain yang diunggah; serta riwayat lamaran dan komunikasi. Jika mencantumkan kontak keluarga darurat, kandidat harus memberi tahu orang tersebut dan hanya memberikan data yang diperlukan.</p>

            <h2>Akses, penerima, dan keamanan</h2>
            <p>Data lamaran dan dokumen dapat diakses oleh petugas HRD yang berwenang untuk keperluan rekrutmen. Data tidak dipublikasikan sebagai profil publik. Penyedia hosting, penyimpanan, email, atau layanan teknis dapat memproses data atas instruksi perusahaan sesuai konfigurasi layanan dan kewajiban perlindungan data. Berkas disimpan pada penyimpanan privat aplikasi; akses dilindungi autentikasi dan otorisasi.</p>

            <h2>Retensi</h2>
            <p>Data disimpan selama proses rekrutmen dan ditinjau untuk dihapus atau dianonimkan paling lambat dua tahun setelah aktivitas rekrutmen terakhir. Data dapat disimpan lebih lama hanya jika diperlukan untuk kewajiban hukum atau penyelesaian sengketa. Perusahaan perlu menerapkan jadwal retensi dan penghapusan yang sesuai dengan proses operasionalnya.</p>

            <h2>Hak dan permintaan</h2>
            <p>Sesuai ketentuan yang berlaku, kandidat dapat meminta informasi dan akses, memperbaiki data, menarik persetujuan, meminta penghentian atau penghapusan pemrosesan, serta mengajukan keluhan. Ajukan permintaan melalui <a href="mailto:{{ config('careers.hrd_email') }}">{{ config('careers.hrd_email') }}</a>. Kami akan memverifikasi pemohon dan menanggapi sesuai batas waktu serta pengecualian yang ditentukan hukum. Penarikan persetujuan tidak membatalkan pemrosesan yang telah dilakukan secara sah sebelumnya.</p>

            <h2>Rujukan resmi</h2>
            <ul>
                <li><a href="https://jdih.komdigi.go.id/produk_hukum/view/id/832/t/undangundang+nomor+27+tahun+2022" target="_blank" rel="noopener noreferrer">UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi — JDIH Komdigi</a></li>
                <li><a href="https://peraturan.bpk.go.id/Details/229798/uu-no-27-tahun-2022" target="_blank" rel="noopener noreferrer">Status dan metadata UU No. 27 Tahun 2022 — Database Peraturan BPK</a></li>
            </ul>
            <p class="privacy-policy-disclaimer">Pemberitahuan ini adalah informasi operasional portal, bukan nasihat hukum. Perusahaan perlu memastikan isi, dasar hukum, jadwal retensi, kontak, dan praktik aktual ditinjau penasihat hukum sebelum penggunaan produksi.</p>
        </article>
    </main>
@endsection
