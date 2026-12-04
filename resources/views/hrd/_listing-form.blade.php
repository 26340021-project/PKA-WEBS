<form class="hrd-listing-form" method="POST" action="{{ $action }}">
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif
    <div class="hrd-form-grid">
        <label class="form-field"><span class="form-label">Judul posisi</span><input class="form-control" name="title" value="{{ old('title', $listing?->title) }}" required maxlength="180"></label>
        <label class="form-field"><span class="form-label">Divisi</span><input class="form-control" name="department" value="{{ old('department', $listing?->department) }}" required maxlength="100"></label>
        <label class="form-field"><span class="form-label">Lokasi</span><input class="form-control" name="location" value="{{ old('location', $listing?->location) }}" required maxlength="160"></label>
        <label class="form-field"><span class="form-label">Tipe pekerjaan</span><input class="form-control" name="employment_type" value="{{ old('employment_type', $listing?->employment_type ?? 'Full-time') }}" required maxlength="60"></label>
        <label class="form-field"><span class="form-label">Mode kerja</span><input class="form-control" name="workplace_mode" value="{{ old('workplace_mode', $listing?->workplace_mode ?? 'On-site') }}" required maxlength="60"></label>
        <label class="form-field"><span class="form-label">Batas lamaran</span><input class="form-control" type="date" name="deadline" value="{{ old('deadline', $listing?->deadline?->format('Y-m-d')) }}"></label>
        <label class="form-field"><span class="form-label">Gaji minimum / bulan</span><input class="form-control" type="number" min="0" name="salary_min" value="{{ old('salary_min', $listing?->salary_min) }}"></label>
        <label class="form-field"><span class="form-label">Gaji maksimum / bulan</span><input class="form-control" type="number" min="0" name="salary_max" value="{{ old('salary_max', $listing?->salary_max) }}"></label>
        <p class="form-hint hrd-form-wide">Jika angka gaji belum diisi, portal akan menampilkan "UMK SEMARANG" dengan besaran mengikuti penetapan UMK Kota Semarang tahun berjalan.</p>
        <label class="form-field"><span class="form-label">Poster lowongan</span>
            <select class="form-control" name="image_path">
                <option value="">Tanpa poster</option>
                @foreach (\App\Models\CareerListing::POSTER_IMAGES as $path => $label)
                    <option value="{{ $path }}" @selected(old('image_path', $listing?->image_path) === $path)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($listing?->image_path)
                <img class="hrd-image-preview" src="{{ asset($listing->image_path) }}" alt="Poster {{ $listing->title }}" loading="lazy">
            @endif
        </label>
        <label class="form-field"><span class="form-label">Status publikasi</span>
            <select class="form-control" name="status" required>
                @foreach (['draft' => 'Draft', 'published' => 'Terbit', 'closed' => 'Ditutup'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $listing?->status ?? 'draft') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-field hrd-form-wide"><span class="form-label">Deskripsi</span><textarea class="form-control" name="description" rows="4" required maxlength="8000">{{ old('description', $listing?->description) }}</textarea></label>
        <label class="form-field"><span class="form-label">Persyaratan (satu per baris)</span><textarea class="form-control" name="requirements_text" rows="4">{{ old('requirements_text', implode("\n", $listing?->requirements ?? [])) }}</textarea></label>
        <label class="form-field"><span class="form-label">Tanggung jawab (satu per baris)</span><textarea class="form-control" name="responsibilities_text" rows="4">{{ old('responsibilities_text', implode("\n", $listing?->responsibilities ?? [])) }}</textarea></label>
        <label class="form-field hrd-form-wide"><span class="form-label">Keahlian untuk pencocokan (satu per baris)</span><textarea class="form-control" name="matching_skills_text" rows="3">{{ old('matching_skills_text', implode("\n", $listing?->matching_skills ?? [])) }}</textarea></label>
        <label class="hrd-check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $listing?->is_featured ?? false))> Jadikan posisi pilihan</label>
        <label class="hrd-check"><input type="checkbox" name="is_sample" value="1" @checked(old('is_sample', $listing?->is_sample ?? false))> Tandai sebagai contoh</label>
    </div>
    <button class="button button-primary button-small" type="submit">{{ $method === 'PUT' ? 'Simpan perubahan' : 'Buat lowongan' }}</button>
</form>
