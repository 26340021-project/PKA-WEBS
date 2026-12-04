<h1>Pembaruan status lamaran</h1>
<p>Halo {{ $application->user->name }},</p>
<p>Status lamaran Anda untuk posisi <strong>{{ $application->careerListing->title }}</strong> telah diperbarui menjadi:</p>
<p><strong>{{ [
    'submitted' => 'Lamaran terkirim',
    'under_review' => 'Sedang ditinjau HRD',
    'in_process' => 'Sedang diproses',
    'accepted' => 'Diterima',
    'rejected' => 'Belum sesuai',
][$application->status] ?? $application->status }}</strong></p>
<p>Silakan masuk ke portal karier untuk memantau perkembangan selanjutnya.</p>
