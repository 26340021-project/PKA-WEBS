<h1>Lamaran kerja baru diterima</h1>
<p>Posisi: <strong>{{ $application->careerListing->title }}</strong></p>
<p>Nama kandidat: {{ $application->user->name }}</p>
<p>Email kandidat: {{ $application->user->email }}</p>
<p>Lamaran dikirim pada {{ $application->created_at->format('d-m-Y H:i') }}.</p>
<p>Masuk ke dashboard HRD untuk melihat pesan lamaran dan mengunduh CV kandidat.</p>
