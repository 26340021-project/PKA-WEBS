<?php

namespace Tests\Feature;

use App\Mail\ApplicationStatusUpdated;
use App\Mail\ApplicationSubmitted;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\CareerListing;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_lists_published_positions_and_marks_demo_content(): void
    {
        CareerListing::create($this->listingData());

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Staff Administrasi')
            ->assertSee('job-company-logo', false)
            ->assertSee('UMK SEMARANG')
            ->assertSee('Peta lokasi PT Putra Kusuma Agung di Gisikdrono, Semarang')
            ->assertSee('https://maps.app.goo.gl/PGaubjDnJkHfxUYK9')
            ->assertDontSee('Siapkan ceritamu.')
            ->assertSee('Konten demonstrasi.')
            ->assertSee('Asisten Virtual')
            ->assertSee('data-faq-widget', false);
    }

    public function test_job_posters_appear_on_public_cards_and_details(): void
    {
        $listing = CareerListing::create($this->listingData([
            'image_path' => 'images/jobs/farmasi-positions.jpeg',
        ]));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('images/jobs/farmasi-positions.jpeg');

        $this->get(route('jobs.show', $listing))
            ->assertOk()
            ->assertSee('Poster informasi lowongan')
            ->assertSee('UMK Kota Semarang yang berlaku pada tahun berjalan')
            ->assertSee('images/jobs/farmasi-positions.jpeg');
    }

    public function test_candidate_can_register_and_save_a_private_cv(): void
    {
        Storage::fake('local');
        $this->fakeTurnstileSuccess();

        $response = $this->post('/register', [
            'name' => 'Dina Pratama',
            'email' => 'dina@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'hrd',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $this->assertAuthenticated();
        $this->assertSame('candidate', auth()->user()->role);
        $this->assertDatabaseHas('users', [
            'email' => 'dina@example.com',
            'name' => 'DINA PRATAMA',
        ]);

        $this->put('/profile', [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'phone' => '+628123456789',
            'location' => 'Semarang',
            'headline' => 'Staf administrasi',
            'summary' => 'Berpengalaman mengelola dokumen dan laporan.',
            'skills' => "Excel\nAdministrasi",
            'experience' => 'Dua tahun pengalaman administrasi.',
            'education' => 'SMK Administrasi',
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 test document'),
            'photo' => UploadedFile::fake()->createWithContent('candidate-photo.jpg', file_get_contents(public_path('images/pka-logo.jpeg'))),
        ])->assertRedirect(route('profile.edit'));

        $profile = CandidateProfile::firstOrFail();
        $this->assertSame(['Excel', 'Administrasi'], $profile->skills);
        Storage::disk('local')->assertExists($profile->cv_file_path);
        Storage::disk('local')->assertExists($profile->photo_path);
        $this->get(route('profile.cv'))->assertOk();
        $this->get(route('profile.photo'))->assertOk();
    }

    public function test_candidate_files_use_the_configured_private_storage_disk(): void
    {
        Storage::fake('s3');
        config()->set('filesystems.private', 's3');
        $candidate = User::factory()->create();

        $this->actingAs($candidate)->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 test document'),
        ])->assertRedirect(route('profile.edit'));

        $profile = $candidate->fresh()->candidateProfile;
        Storage::disk('s3')->assertExists($profile->cv_file_path);
        $this->get(route('profile.cv'))->assertOk();
    }

    public function test_candidate_biodata_and_supporting_documents_are_private_and_available_to_hrd(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();

        $this->actingAs($candidate)->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'birth_place' => 'Semarang',
            'birth_date' => '1995-08-03',
            'nik' => '1234567890123456',
            'address' => 'Jl. Contoh No. 10, Semarang',
            'gender' => 'female',
            'last_education' => 'SMA',
            'major' => 'IPA',
            'graduation_year' => '2013',
            'work_history' => [
                ['company' => 'PT Contoh', 'department' => 'Administrasi', 'period' => '2014-2018'],
                ['company' => '', 'department' => '', 'period' => ''],
                ['company' => '', 'department' => '', 'period' => ''],
            ],
            'mother_name' => 'Siti Aminah',
            'emergency_contact_name' => 'Budi Pratama',
            'emergency_contact_phone' => '+628123456789',
            'emergency_contact_address' => 'Jl. Keluarga No. 5',
            'ktp_document' => UploadedFile::fake()->createWithContent('ktp.pdf', '%PDF-1.4 KTP'),
            'diploma_document' => UploadedFile::fake()->createWithContent('ijazah.pdf', '%PDF-1.4 ijazah'),
            'certificate_document' => UploadedFile::fake()->createWithContent('sertifikat.pdf', '%PDF-1.4 sertifikat'),
            'other_document' => UploadedFile::fake()->createWithContent('dokumen.pdf', '%PDF-1.4 dokumen'),
        ])->assertRedirect(route('profile.edit'));

        $profile = $candidate->fresh()->candidateProfile;
        $this->assertNotNull($profile->privacy_consent_at);
        $this->assertSame(CandidateProfile::PRIVACY_NOTICE_VERSION, $profile->privacy_notice_version);
        $this->assertSame('1234567890123456', $profile->nik);
        $this->assertSame('Semarang', $profile->birth_place);
        $this->assertSame([['company' => 'PT Contoh', 'department' => 'Administrasi', 'period' => '2014-2018']], $profile->work_history);
        $this->assertNotSame('1234567890123456', DB::table('candidate_profiles')->where('user_id', $candidate->id)->value('nik'));

        foreach ([$profile->ktp_file_path, $profile->diploma_file_path, $profile->certificate_file_path, $profile->other_file_path] as $path) {
            Storage::disk('local')->assertExists($path);
        }

        $this->from(route('profile.edit'))->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'nik' => '123',
            'ktp_document' => UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream'),
        ])->assertSessionHasErrors(['nik', 'ktp_document']);
        $this->assertCount(4, Storage::disk('local')->allFiles('candidate-documents'));

        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();
        $this->actingAs($hrd)->get(route('hrd.accounts.show', $candidate))
            ->assertOk()
            ->assertSee('BIODATA KARYAWAN')
            ->assertSee('1234567890123456')
            ->assertSee('Siti Aminah')
            ->assertSee('Unduh KTP')
            ->assertSee('Unduh Ijazah')
            ->assertSee('Unduh Sertifikat');

        $documentResponse = $this->get(route('hrd.accounts.documents', ['candidate' => $candidate, 'document' => 'ktp']))
            ->assertOk();
        $this->assertStringContainsString('private', $documentResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $documentResponse->headers->get('Cache-Control'));

        $this->actingAs($candidate->fresh())
            ->get(route('hrd.accounts.documents', ['candidate' => $candidate, 'document' => 'ktp']))
            ->assertForbidden();

        $certificatePath = $profile->certificate_file_path;
        $this->actingAs($candidate->fresh())->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'remove_certificate_document' => '1',
            'current_password' => 'wrong-password',
        ])->assertSessionHasErrors('current_password');
        Storage::disk('local')->assertExists($certificatePath);

        $this->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'remove_certificate_document' => '1',
            'current_password' => 'password',
        ])->assertRedirect(route('profile.edit'));
        Storage::disk('local')->assertMissing($certificatePath);
        $this->assertNull($candidate->fresh()->candidateProfile->certificate_file_path);

        $this->put(route('profile.update'), [
            'remove_certificate_document' => '1',
            'certificate_document' => UploadedFile::fake()->createWithContent('sertifikat-baru.pdf', '%PDF-1.4 updated certificate'),
        ])->assertRedirect(route('profile.edit'));
        $replacementPath = $candidate->fresh()->candidateProfile->certificate_file_path;
        $this->assertNotNull($replacementPath);
        $this->assertNotSame($certificatePath, $replacementPath);
        Storage::disk('local')->assertExists($replacementPath);
    }

    public function test_profile_submission_requires_consent_and_hrd_cannot_read_or_edit_unconsented_private_data(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();

        $this->actingAs($candidate)->put(route('profile.update'), [
            'nik' => '1234567890123456',
        ])->assertSessionHasErrors(['privacy_consent', 'privacy_notice_version']);
        $this->assertDatabaseMissing('candidate_profiles', ['user_id' => $candidate->id]);

        $candidate->candidateProfile()->create([
            'nik' => '1234567890123456',
            'birth_place' => 'Semarang',
            'skills' => ['Excel'],
            'cv_file_path' => 'candidate-cvs/private-cv.pdf',
            'ktp_file_path' => 'candidate-documents/private-ktp.pdf',
        ]);
        $listing = CareerListing::create($this->listingData());
        $this->actingAs($candidate->fresh())
            ->postJson(route('jobs.match', $listing))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Baca pemberitahuan privasi dan setujui pemrosesan profil sebelum menghitung kecocokan.');

        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)
            ->get(route('hrd.accounts.show', $candidate))
            ->assertOk()
            ->assertDontSee('1234567890123456')
            ->assertDontSee('Semarang')
            ->assertSee('belum ada persetujuan', false);
        $this->get(route('hrd.accounts.cv', $candidate))->assertForbidden();
        $this->get(route('hrd.accounts.documents', ['candidate' => $candidate, 'document' => 'ktp']))->assertForbidden();
        $this->put(route('hrd.accounts.update', $candidate), [
            'name' => $candidate->name,
            'email' => $candidate->email,
            'birth_place' => 'Demak',
        ])->assertForbidden();

        $this->assertSame('Semarang', $candidate->fresh()->candidateProfile->birth_place);
    }

    public function test_candidate_can_save_privacy_consent_immediately_and_will_not_be_prompted_again(): void
    {
        $candidate = User::factory()->create();
        $candidate->forceFill(['role' => 'candidate'])->save();
        $this->actingAs($candidate->fresh())
            ->postJson(route('profile.privacy-consent'), [
                'privacy_consent' => '1',
                'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            ])
            ->assertOk()
            ->assertJsonPath('consented', true);

        $profile = $candidate->fresh()->candidateProfile;
        $consentedAt = $profile->privacy_consent_at->toDateTimeString();
        $this->assertSame(CandidateProfile::PRIVACY_NOTICE_VERSION, $profile->privacy_notice_version);

        $this->actingAs($candidate->fresh())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('data-privacy-consent-notice', false);

        $this->put(route('profile.update'), ['phone' => '+628123456789'])
            ->assertRedirect(route('profile.edit'));

        $profile = $candidate->fresh()->candidateProfile;
        $this->assertSame('+628123456789', $profile->phone);
        $this->assertSame($consentedAt, $profile->privacy_consent_at->toDateTimeString());
    }

    public function test_candidate_profile_edit_preserves_unreadable_ciphertext_until_replaced(): void
    {
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create(['nik' => '1234567890123456']);
        $ciphertext = Crypt::encryptString('1234567890123456');
        $payload = json_decode(base64_decode($ciphertext), true);
        $payload['mac'] = str_repeat('0', strlen($payload['mac']));
        $invalidCiphertext = base64_encode(json_encode($payload));
        DB::table('candidate_profiles')->where('user_id', $candidate->id)->update(['nik' => $invalidCiphertext]);

        $this->actingAs($candidate)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Sebagian data profil belum bisa ditampilkan saat ini.');

        $this->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'nik' => '',
        ])->assertRedirect(route('profile.edit'));

        $this->assertSame(
            $invalidCiphertext,
            DB::table('candidate_profiles')->where('user_id', $candidate->id)->value('nik'),
        );
    }

    public function test_hrd_candidate_detail_rejects_plaintext_biodata_until_encrypted_migration_runs(): void
    {
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create();
        DB::table('candidate_profiles')->where('user_id', $candidate->id)->update([
            'birth_place' => 'Semarang',
            'birth_date' => '1995-08-03',
            'nik' => '1234567890123456',
            'address' => 'Jl. Contoh No. 10',
            'gender' => 'female',
            'mother_name' => 'Siti Aminah',
            'emergency_contact_name' => 'Budi Pratama',
            'emergency_contact_phone' => '+628123456789',
            'emergency_contact_address' => 'Jl. Keluarga No. 5',
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)
            ->get(route('hrd.accounts.show', $candidate))
            ->assertOk()
            ->assertDontSee('1234567890123456')
            ->assertSee('belum ada persetujuan', false);

        try {
            $candidate->fresh()->candidateProfile->nik;
            $this->fail('Plaintext data must trigger an encrypted-cast failure.');
        } catch (DecryptException) {
            $this->assertTrue(true);
        }

        $migration = require database_path('migrations/2026_12_04_000001_encrypt_legacy_candidate_biodata.php');
        $migration->up();

        $storedNik = DB::table('candidate_profiles')->where('user_id', $candidate->id)->value('nik');
        $this->assertNotSame('1234567890123456', $storedNik);
        $this->assertSame('1234567890123456', Crypt::decryptString($storedNik));

        DB::table('candidate_profiles')->where('user_id', $candidate->id)->update([
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $this->get(route('hrd.accounts.show', $candidate))
            ->assertOk()
            ->assertSee('1234567890123456')
            ->assertSee('Siti Aminah')
            ->assertSee('Jl. Keluarga No. 5');
    }

    public function test_legacy_biodata_migration_does_not_reencrypt_ciphertext_that_fails_decryption(): void
    {
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create();

        $ciphertext = Crypt::encryptString('1234567890123456');
        $payload = json_decode(base64_decode($ciphertext), true);
        $payload['mac'] = str_repeat('0', strlen($payload['mac']));
        $invalidCiphertext = base64_encode(json_encode($payload));
        DB::table('candidate_profiles')->where('user_id', $candidate->id)->update(['nik' => $invalidCiphertext]);

        $migration = require database_path('migrations/2026_12_04_000001_encrypt_legacy_candidate_biodata.php');

        // Undecryptable ciphertext is skipped (logged) so the deploy does not crash, and is never re-encrypted.
        $migration->up();

        $this->assertSame(
            $invalidCiphertext,
            DB::table('candidate_profiles')->where('user_id', $candidate->id)->value('nik'),
        );
    }

    public function test_candidate_profile_edit_fields_are_available_on_one_page(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Simpan profil');

        $content = $response->getContent();
        $this->assertSame(1, substr_count($content, 'class="profile-form candidate-profile-form"'));

        foreach ([
            'phone',
            'location',
            'birth_place',
            'birth_date',
            'nik',
            'address',
            'gender',
            'last_education',
            'major',
            'graduation_year',
            'mother_name',
            'emergency_contact_name',
            'emergency_contact_phone',
            'emergency_contact_address',
            'photo',
            'headline',
            'summary',
            'skills',
            'experience',
            'education',
            'cv',
            'ktp_document',
            'diploma_document',
            'certificate_document',
            'other_document',
        ] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
        $response->assertSee('name="work_history[0][company]"', false);
        $response->assertSee('data-photo-crop', false)
            ->assertSee('data-photo-zoom', false)
            ->assertSee('data-photo-crop-stage', false)
            ->assertSee('Sentuh lalu geser foto');
    }

    public function test_async_candidate_profile_upload_returns_json_success_and_validation_errors(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();
        $headers = ['Accept' => 'application/json'];

        $this->actingAs($candidate)->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'phone' => '+628123456789',
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 test document'),
        ], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Profil dan berkas berhasil diperbarui.')
            ->assertJsonPath('redirect', route('profile.edit'));

        Storage::disk('local')->assertExists($candidate->fresh()->candidateProfile->cv_file_path);

        $this->put(route('profile.update'), [
            'cv' => UploadedFile::fake()->create('invalid.exe', 10, 'application/octet-stream'),
        ], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cv');
    }

    public function test_candidate_dashboard_shows_profile_completion_and_hides_missing_data_prompt_when_complete(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();

        $this->actingAs($candidate)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('candidate-profile-card', false)
            ->assertSee('Lengkapi profilmu')
            ->assertSee('Nomor telepon');

        Storage::disk('local')->put('candidate-cvs/cv.pdf', '%PDF-1.4 test');
        $candidate->candidateProfile()->create([
            'phone' => '+628123456789',
            'location' => 'Semarang',
            'headline' => 'Staf administrasi',
            'summary' => 'Berpengalaman mengelola dokumen.',
            'last_education' => 'D3 Administrasi',
            'skills' => ['Administrasi'],
            'experience' => 'Dua tahun pengalaman.',
            'cv_file_path' => 'candidate-cvs/cv.pdf',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Profil lengkap')
            ->assertSee('D3 Administrasi')
            ->assertDontSee('Lengkapi profilmu');
    }

    public function test_complete_candidate_profile_is_read_only_until_password_is_verified(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('candidate-cvs/complete-cv.pdf', '%PDF-1.4 test');
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create([
            'phone' => '+628123456789',
            'location' => 'Semarang',
            'headline' => 'Staf administrasi',
            'summary' => 'Berpengalaman mengelola dokumen.',
            'last_education' => 'D3 Administrasi',
            'skills' => ['Administrasi'],
            'experience' => 'Dua tahun pengalaman.',
            'cv_file_path' => 'candidate-cvs/complete-cv.pdf',
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $this->actingAs($candidate);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('candidate-profile-view')
            ->assertSee('candidate-profile-view-photo')
            ->assertSee('Edit profil')
            ->assertSee('Dua tahun pengalaman.')
            ->assertDontSee('data-async-upload');

        $this->putJson(route('profile.update'), ['headline' => 'Tidak terverifikasi'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Sesi verifikasi berakhir. Verifikasi kata sandi kembali sebelum mengedit profil.');

        $this->post(route('profile.edit.verify'), ['edit_password' => 'wrong-password'])
            ->assertSessionHasErrors('edit_password');
        $this->assertAuthenticatedAs($candidate);

        $this->post(route('profile.edit.verify'), ['edit_password' => 'password'])
            ->assertRedirect(route('profile.edit'));
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-async-upload')
            ->assertSee('Simpan profil');

        $this->put(route('profile.update'), ['headline' => 'Koordinator administrasi'])
            ->assertRedirect(route('profile.edit'));
        $this->assertSame('Koordinator administrasi', $candidate->fresh()->candidateProfile->headline);
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('candidate-profile-view')
            ->assertSee('Koordinator administrasi')
            ->assertDontSee('data-async-upload');
    }

    public function test_candidate_navigation_pages_are_separate_and_restricted_to_candidates(): void
    {
        $candidate = User::factory()->create();

        $this->actingAs($candidate)
            ->get(route('candidate.applications'))
            ->assertOk()
            ->assertSee('Lamaran saya')
            ->assertSee('Belum ada lamaran');

        $this->get(route('candidate.recommendations'))
            ->assertOk()
            ->assertSee('Rekomendasi posisi')
            ->assertSee('Rekomendasi akan muncul di sini');

        $listing = CareerListing::create($this->listingData());
        $candidate->applications()->create([
            'career_listing_id' => $listing->id,
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'resume_path' => 'candidate-cvs/cv.pdf',
        ]);
        $this->get(route('candidate.applications'))
            ->assertOk()
            ->assertSee($listing->title)
            ->assertSee('Pesan dengan HRD')
            ->assertSee('STATUS PROSES');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($listing->title)
            ->assertDontSee('Pesan dengan HRD');

        $hrd = User::factory()->create(['role' => 'hrd']);
        $this->actingAs($hrd)
            ->get(route('candidate.applications'))
            ->assertForbidden();
        $this->get(route('candidate.recommendations'))
            ->assertForbidden();
    }

    public function test_candidate_employee_and_hrd_menus_render_local_cc0_3d_icons(): void
    {
        foreach ([
            'chart',
            'file-text',
            'star',
            'boy',
            'clock',
            'calendar',
            'folder',
            'shield',
            'bag',
            'chat-bubble',
            'medal',
        ] as $icon) {
            $this->assertFileExists(public_path('images/3d-icons/'.$icon.'.webp'));
        }

        $candidate = User::factory()->create();
        $candidateHtml = $this->actingAs($candidate)->get(route('dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertSame(5, substr_count($candidateHtml, 'class="premium-menu-icon"'));
        $this->assertStringContainsString('images/3d-icons/chart.webp', $candidateHtml);
        $this->assertStringContainsString('images/3d-icons/star.webp', $candidateHtml);
        $this->assertStringNotContainsString('supabase.co', $candidateHtml);

        $employee = User::factory()->create();
        $employee->forceFill(['role' => 'employee'])->save();
        $employee->employeeRecord()->create([
            'job_title' => 'Staf',
            'started_on' => today()->toDateString(),
        ]);
        $employeeHtml = $this->actingAs($employee)->get(route('employee.profile'))
            ->assertOk()
            ->getContent();
        $this->assertSame(5, substr_count($employeeHtml, 'class="premium-menu-icon"'));

        $hrd = User::factory()->create(['role' => 'hrd']);
        $hrdHtml = $this->actingAs($hrd)->get(route('hrd.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertSame(8, substr_count($hrdHtml, 'class="premium-hrd-icon"'));
        $this->assertStringContainsString('images/3d-icons/chat-bubble.webp', $hrdHtml);
    }

    public function test_every_authentication_password_field_has_an_accessible_visibility_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle')
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-label="Tampilkan kata sandi"', false);

        $register = $this->get(route('register'))
            ->assertOk()
            ->assertSee('aria-controls="password_confirmation"', false)
            ->assertSee('minlength="12"', false);

        $this->assertSame(2, substr_count($register->getContent(), 'data-password-toggle aria-controls='));
    }

    public function test_candidate_logout_requires_a_valid_password_but_other_roles_keep_their_logout_flow(): void
    {
        $candidate = User::factory()->create();

        $this->actingAs($candidate)
            ->post(route('logout'))
            ->assertSessionHasErrors('current_password');
        $this->assertAuthenticatedAs($candidate);

        $this->post(route('logout'), ['current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');
        $this->assertAuthenticatedAs($candidate);

        $profileResponse = $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Keamanan akun & keluar')
            ->assertSee('Keluar dari akun')
            ->assertSee('action="'.route('logout').'"', false);
        $this->assertSame(1, substr_count($profileResponse->getContent(), 'action="'.route('logout').'"'));

        $this->post(route('logout'), ['current_password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertGuest();

        $hrd = User::factory()->create(['role' => 'hrd']);
        $this->actingAs($hrd)
            ->post(route('logout'))
            ->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_candidate_must_have_a_cv_before_applying_and_cannot_apply_twice(): void
    {
        Storage::fake('local');
        Mail::fake();
        $user = User::factory()->create();
        $listing = CareerListing::create($this->listingData());

        $this->actingAs($user->fresh())->post(route('jobs.apply', $listing), [
            'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
        ])->assertRedirect(route('profile.edit'));

        Storage::disk('local')->put('candidate-cvs/cv.pdf', '%PDF-1.4 test');
        $user->candidateProfile()->create([
            'skills' => ['Excel'],
            'cv_file_path' => 'candidate-cvs/cv.pdf',
        ]);
        $this->actingAs($user->fresh());

        $this->get(route('privacy.notice'))
            ->assertOk()
            ->assertSee('UU No. 27 Tahun 2022')
            ->assertSee('penghapusan');
        $this->post(route('jobs.apply', $listing), [
            'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
        ])->assertSessionHasErrors(['privacy_consent', 'privacy_notice_version']);

        $payload = [
            'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ];
        $this->post(route('jobs.apply', $listing), $payload)->assertRedirect(route('dashboard'));
        $this->assertDatabaseCount('applications', 1);
        $this->assertNotNull(CandidateProfile::firstOrFail()->privacy_consent_at);
        Mail::assertSent(
            ApplicationSubmitted::class,
            fn (ApplicationSubmitted $mail): bool => $mail->hasTo('putrakusumaagung@gmail.com'),
        );
        $originalCv = CandidateProfile::firstOrFail()->cv_file_path;

        $this->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'skills' => 'Excel',
            'cv' => UploadedFile::fake()->createWithContent('replacement.pdf', '%PDF-1.4 replacement'),
        ])->assertRedirect(route('profile.edit'));

        Storage::disk('local')->assertExists($originalCv);
        $this->assertNotSame($originalCv, CandidateProfile::firstOrFail()->cv_file_path);

        $this->from(route('jobs.show', $listing))
            ->post(route('jobs.apply', $listing), $payload)
            ->assertRedirect(route('jobs.show', $listing))
            ->assertSessionHasErrors('application');

        $this->assertSame(1, Application::count());
    }

    public function test_candidate_cannot_apply_with_a_cv_path_that_is_missing_from_private_storage(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create([
            'cv_file_path' => 'candidate-cvs/missing-cv.pdf',
        ]);
        $listing = CareerListing::create($this->listingData());

        $this->actingAs($candidate->fresh())
            ->from(route('jobs.show', $listing))
            ->post(route('jobs.apply', $listing), [
                'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
                'privacy_consent' => '1',
                'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('applications', 0);
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('CV sebelumnya tidak tersedia di penyimpanan.');
    }

    public function test_hrd_can_manage_listings_update_application_status_and_chat_with_candidates(): void
    {
        Mail::fake();
        Storage::fake('local');
        Storage::disk('local')->put('candidate-cvs/cv.pdf', '%PDF-1.4 test');

        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create([
            'phone' => '+628123456789',
            'cv_file_path' => 'candidate-cvs/cv.pdf',
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $listing = CareerListing::create($this->listingData());
        $application = Application::create([
            'user_id' => $candidate->id,
            'career_listing_id' => $listing->id,
            'status' => 'submitted',
            'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
            'resume_path' => 'candidate-cvs/cv.pdf',
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)
            ->get(route('hrd.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard HRD')
            ->assertSee('images/pka-logo.jpeg')
            ->assertSee('Aktivitas lamaran')
            ->assertSee('Status kandidat')
            ->assertSee('Lowongan terbaru');
        $this->get(route('hrd.applications.index'))
            ->assertOk()
            ->assertSee($candidate->email)
            ->assertSee('Tulis email di Gmail')
            ->assertSee('data-candidate-email-open', false)
            ->assertSee('data-copy-candidate-email', false)
            ->assertSee('mail.google.com/mail/?view=cm', false)
            ->assertSee('Status kandidat');
        $this->get(route('hrd.listings.index'))
            ->assertOk()
            ->assertSee('Tambah lowongan baru');

        $this->actingAs($hrd)->put(route('hrd.applications.update', $application), [
            'status' => 'in_process',
        ])->assertRedirect(route('hrd.applications.index'));
        $this->assertDatabaseHas('applications', ['id' => $application->id, 'status' => 'in_process']);
        Mail::assertSent(
            ApplicationStatusUpdated::class,
            fn (ApplicationStatusUpdated $mail): bool => $mail->hasTo($candidate->email),
        );

        $this->post(route('hrd.chat.messages.store', $application), [
            'body' => 'Kami ingin menjadwalkan wawancara.',
        ])->assertRedirect(route('hrd.chat.index', $application));
        $this->assertDatabaseHas('application_messages', [
            'application_id' => $application->id,
            'sender_id' => $hrd->id,
            'body' => 'Kami ingin menjadwalkan wawancara.',
        ]);
        $this->get(route('hrd.chat.index', $application))
            ->assertOk()
            ->assertSee('Kami ingin menjadwalkan wawancara.');

        $this->post(route('hrd.listings.store'), [
            'title' => 'Analis Data',
            'department' => 'Teknologi',
            'location' => 'Semarang',
            'employment_type' => 'Full-time',
            'workplace_mode' => 'Hybrid',
            'description' => 'Menganalisis data operasional dan menyusun laporan berkala.',
            'requirements_text' => "Analitis\nTeliti",
            'responsibilities_text' => 'Menyusun laporan',
            'matching_skills_text' => 'Excel',
            'image_path' => 'images/jobs/farmasi-positions.jpeg',
            'status' => 'draft',
        ])->assertRedirect(route('hrd.listings.index'));
        $this->assertDatabaseHas('career_listings', [
            'slug' => 'analis-data',
            'status' => 'draft',
            'image_path' => 'images/jobs/farmasi-positions.jpeg',
        ]);

        $this->get(route('hrd.applications.cv', $application))->assertOk();
    }

    public function test_hrd_dashboard_excludes_expired_positions_and_listing_and_application_deletes_cascade(): void
    {
        $activeListing = CareerListing::create($this->listingData([
            'status' => 'published',
            'deadline' => now()->addDay()->toDateString(),
        ]));
        CareerListing::create($this->listingData([
            'slug' => 'posisi-kedaluwarsa',
            'title' => 'Posisi Kedaluwarsa',
            'status' => 'published',
            'deadline' => now()->subDay()->toDateString(),
        ]));
        $candidate = User::factory()->create();
        $application = Application::create([
            'user_id' => $candidate->id,
            'career_listing_id' => $activeListing->id,
            'status' => 'submitted',
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'resume_path' => 'candidate-cvs/cv.pdf',
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)
            ->get(route('hrd.dashboard'))
            ->assertOk()
            ->assertViewHas('activeListingCount', 1);

        $this->put(route('hrd.listings.update', $activeListing), [
            ...$this->listingData([
                'title' => 'Analis Operasional',
                'status' => 'draft',
                'deadline' => now()->addDays(10)->toDateString(),
            ]),
            'requirements_text' => "Teliti\nKomunikatif",
            'responsibilities_text' => 'Menyusun laporan',
            'matching_skills_text' => 'Excel',
        ])->assertRedirect(route('hrd.listings.index'));
        $activeListing->refresh();
        $this->assertSame('analis-operasional', $activeListing->slug);
        $this->assertSame(['Teliti', 'Komunikatif'], $activeListing->requirements);

        $message = $application->messages()->create([
            'sender_id' => $hrd->id,
            'body' => 'Pesan internal.',
        ]);
        $this->delete(route('hrd.applications.destroy', $application))
            ->assertRedirect(route('hrd.applications.index'));
        $this->assertDatabaseMissing('applications', ['id' => $application->id]);
        $this->assertDatabaseMissing('application_messages', ['id' => $message->id]);

        $secondApplication = Application::create([
            'user_id' => $candidate->id,
            'career_listing_id' => $activeListing->id,
            'status' => 'submitted',
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'resume_path' => 'candidate-cvs/cv.pdf',
        ]);
        $secondMessage = $secondApplication->messages()->create([
            'sender_id' => $hrd->id,
            'body' => 'Pesan lain.',
        ]);
        $this->delete(route('hrd.listings.destroy', $activeListing))
            ->assertRedirect(route('hrd.listings.index'));
        $this->assertDatabaseMissing('career_listings', ['id' => $activeListing->id]);
        $this->assertDatabaseMissing('applications', ['id' => $secondApplication->id]);
        $this->assertDatabaseMissing('application_messages', ['id' => $secondMessage->id]);
    }

    public function test_hrd_can_manage_candidate_profiles_and_deactivate_accounts_without_losing_history(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('candidate-cvs/private-cv.pdf', '%PDF-1.4 candidate');
        Storage::disk('local')->put('candidate-photos/old-photo.jpg', 'private photo');
        Storage::disk('local')->put('candidate-documents/old-ktp.pdf', '%PDF-1.4 old KTP');
        Storage::disk('local')->put('candidate-documents/old-other.pdf', '%PDF-1.4 old document');

        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create([
            'phone' => '+628123456789',
            'location' => 'Semarang',
            'headline' => 'Staf administrasi',
            'skills' => ['Excel', 'Administrasi'],
            'cv_file_path' => 'candidate-cvs/private-cv.pdf',
            'photo_path' => 'candidate-photos/old-photo.jpg',
            'birth_place' => 'Semarang',
            'birth_date' => '1995-08-03',
            'nik' => '1234567890123456',
            'address' => 'Alamat lama',
            'gender' => 'female',
            'last_education' => 'SMA',
            'major' => 'IPA',
            'graduation_year' => 2013,
            'ktp_file_path' => 'candidate-documents/old-ktp.pdf',
            'other_file_path' => 'candidate-documents/old-other.pdf',
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $listing = CareerListing::create($this->listingData());
        $application = Application::create([
            'user_id' => $candidate->id,
            'career_listing_id' => $listing->id,
            'status' => 'submitted',
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'resume_path' => 'candidate-cvs/private-cv.pdf',
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)
            ->get(route('hrd.accounts.index'))
            ->assertOk()
            ->assertSee($candidate->name)
            ->assertSee('Daftar kandidat');

        $this->get(route('hrd.accounts.show', $candidate))
            ->assertOk()
            ->assertSee($candidate->email)
            ->assertSee('RIWAYAT SELEKSI')
            ->assertSee('1234567890123456')
            ->assertSee('Unduh CV terbaru')
            ->assertSee('Persyaratan posisi');
        $this->get(route('hrd.accounts.photo', $candidate))->assertOk();
        $this->get(route('hrd.accounts.cv', $candidate))->assertOk();
        $this->get(route('hrd.applications.cv', $application))->assertOk();

        $this->put(route('hrd.accounts.update', $candidate), [
            'name' => 'Dina Kandidat',
            'email' => 'dina.candidate@example.com',
            'phone' => '+628111222333',
            'location' => 'Salatiga',
            'headline' => 'Administrator berpengalaman',
            'skills' => "Excel\nAdministrasi",
            'birth_place' => 'Demak',
            'birth_date' => '1996-04-12',
            'nik' => '3210987654321098',
            'address' => 'Alamat baru',
            'gender' => 'female',
            'last_education' => 'D3',
            'major' => 'Administrasi',
            'graduation_year' => '2017',
            'emergency_contact_name' => 'Budi Pratama',
            'emergency_contact_phone' => '+628123456789',
            'ktp_document' => UploadedFile::fake()->createWithContent('new-ktp.pdf', '%PDF-1.4 new KTP'),
            'remove_other_document' => '1',
            'password' => '',
            'password_confirmation' => '',
            'photo' => UploadedFile::fake()->createWithContent('new-photo.jpg', file_get_contents(public_path('images/pka-logo.jpeg'))),
        ])->assertRedirect(route('hrd.accounts.show', $candidate));

        $candidate->refresh()->load('candidateProfile');
        $this->assertSame('Dina Kandidat', $candidate->name);
        $this->assertSame('Salatiga', $candidate->candidateProfile->location);
        $this->assertSame('3210987654321098', $candidate->candidateProfile->nik);
        $this->assertSame('Demak', $candidate->candidateProfile->birth_place);
        $this->assertSame('Alamat baru', $candidate->candidateProfile->address);
        $this->assertSame('Administrasi', $candidate->candidateProfile->major);
        $this->assertNotSame('candidate-documents/old-ktp.pdf', $candidate->candidateProfile->ktp_file_path);
        $this->assertNull($candidate->candidateProfile->other_file_path);
        $this->assertNotSame('candidate-photos/old-photo.jpg', $candidate->candidateProfile->photo_path);
        Storage::disk('local')->assertExists($candidate->candidateProfile->photo_path);
        Storage::disk('local')->assertExists($candidate->candidateProfile->ktp_file_path);
        Storage::disk('local')->assertMissing('candidate-photos/old-photo.jpg');
        Storage::disk('local')->assertMissing('candidate-documents/old-ktp.pdf');
        Storage::disk('local')->assertMissing('candidate-documents/old-other.pdf');

        $this->put(route('hrd.accounts.status', $candidate), ['is_active' => '0'])
            ->assertRedirect(route('hrd.accounts.show', $candidate));
        $this->assertDatabaseHas('users', ['id' => $candidate->id, 'is_active' => false]);
        $this->assertDatabaseHas('applications', ['id' => $application->id]);
        Storage::disk('local')->assertExists('candidate-cvs/private-cv.pdf');

        $this->actingAs($candidate->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($hrd)->put(route('hrd.accounts.status', $candidate), ['is_active' => '1'])
            ->assertRedirect(route('hrd.accounts.show', $candidate));
        $this->assertDatabaseHas('users', ['id' => $candidate->id, 'is_active' => true]);

        $this->post(route('hrd.accounts.store'), [
            'name' => 'Rani Kandidat',
            'email' => 'rani.candidate@example.com',
            'password' => 'Candidate!Password123',
            'password_confirmation' => 'Candidate!Password123',
        ])->assertRedirect();
        $newCandidate = User::where('email', 'rani.candidate@example.com')->firstOrFail();
        $this->assertSame('candidate', $newCandidate->role);
        $this->assertTrue($newCandidate->is_active);
        $this->assertNull($newCandidate->candidateProfile);
    }

    public function test_candidate_cannot_open_hrd_panel_or_message_another_candidates_application(): void
    {
        $candidate = User::factory()->create();
        $otherCandidate = User::factory()->create();
        $listing = CareerListing::create($this->listingData());
        $ownApplication = Application::create([
            'user_id' => $candidate->id,
            'career_listing_id' => $listing->id,
            'status' => 'submitted',
            'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
            'resume_path' => 'private/own-cv.pdf',
        ]);
        $application = Application::create([
            'user_id' => $otherCandidate->id,
            'career_listing_id' => $listing->id,
            'status' => 'submitted',
            'cover_letter' => 'Saya tertarik dengan posisi ini dan ingin bergabung.',
            'resume_path' => 'private/cv.pdf',
        ]);

        $this->actingAs($candidate)
            ->get(route('hrd.dashboard'))
            ->assertForbidden();

        $this->post(route('applications.messages.store', $ownApplication), [
            'body' => 'Saya ingin menanyakan perkembangan lamaran.',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('applications.messages.store', $application), [
            'body' => 'Saya mencoba mengirim pesan ke lamaran orang lain.',
        ])->assertNotFound();

        $this->assertDatabaseCount('application_messages', 1);
    }

    public function test_login_throttles_repeated_failed_attempts(): void
    {
        $this->fakeTurnstileSuccess();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'candidate@example.com',
                'password' => 'incorrect',
                'cf-turnstile-response' => 'valid-turnstile-token',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'candidate@example.com',
            'password' => 'incorrect',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            session('errors')->first('email'),
        );
    }

    public function test_hrd_login_redirects_to_the_protected_panel_after_rotating_session(): void
    {
        $this->fakeTurnstileSuccess();
        $hrd = User::factory()->create([
            'email' => 'hrd@example.com',
            'password' => 'password',
        ]);
        $hrd->forceFill(['role' => 'hrd'])->save();
        $this->get(route('login'));
        $sessionId = $this->app['session']->getId();

        $this->post(route('login.store'), [
            'email' => $hrd->email,
            'password' => 'password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])->assertRedirect(route('hrd.dashboard'));

        $this->assertAuthenticatedAs($hrd);
        $this->assertNotSame($sessionId, $this->app['session']->getId());
    }

    public function test_registration_and_login_require_a_valid_turnstile_token(): void
    {
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
                'hostname' => 'localhost',
            ]),
        ]);

        $this->post(route('register.store'), [
            'name' => 'Dina Pratama',
            'email' => 'dina@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'cf-turnstile-response' => 'invalid-token',
        ])->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseMissing('users', ['email' => 'dina@example.com']);

        $this->post(route('login.store'), [
            'email' => 'candidate@example.com',
            'password' => 'Password123!',
            'cf-turnstile-response' => 'invalid-token',
        ])->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
    }

    public function test_skill_match_is_saved_and_recommendations_appear_on_the_candidate_dashboard(): void
    {
        $user = User::factory()->create();
        $listing = CareerListing::create($this->listingData());
        $user->candidateProfile()->create([
            'skills' => ['  microsoft   excel  ', 'Komunikasi'],
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $this->assertSame('candidate', $user->fresh()->role);

        $this->actingAs($user->fresh());
        $this->postJson(route('jobs.match', $listing))
            ->assertOk()
            ->assertJsonPath('match_percent', 33)
            ->assertJsonPath('matched_skills.0', 'Microsoft Excel')
            ->assertJsonPath('saved', true);

        $recommendation = $user->jobRecommendations()->firstOrFail();
        $this->assertSame(33, $recommendation->match_score);
        $this->assertSame(['Microsoft Excel'], $recommendation->matched_skills);
        $this->assertSame(['Administrasi', 'Pengelolaan dokumen'], $recommendation->missing_skills);

        $user->candidateProfile()->update(['skills' => ['Microsoft Excel', 'Administrasi']]);
        $this->actingAs($user->fresh());
        $this->postJson(route('jobs.match', $listing))
            ->assertOk()
            ->assertJsonPath('match_percent', 67);
        $this->assertDatabaseCount('job_recommendations', 1);
        $this->assertDatabaseHas('job_recommendations', [
            'user_id' => $user->id,
            'career_listing_id' => $listing->id,
            'match_score' => 67,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Posisi yang cocok untukmu')
            ->assertSee('67% cocok');
    }

    public function test_candidate_recommendations_are_generated_and_refreshed_from_profile_skills(): void
    {
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create([
            'skills' => ['Administrasi', 'Microsoft Excel'],
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $bestMatch = CareerListing::create($this->listingData([
            'slug' => 'admin-excel',
            'title' => 'Admin Excel',
            'matching_skills' => ['Administrasi', 'Microsoft Excel'],
        ]));
        $partialMatch = CareerListing::create($this->listingData([
            'slug' => 'admin-dokumen',
            'title' => 'Admin Dokumen',
            'matching_skills' => ['Administrasi', 'Pengelolaan dokumen'],
        ]));
        $appliedListing = CareerListing::create($this->listingData([
            'slug' => 'admin-applied',
            'title' => 'Admin Sudah Dilamar',
            'matching_skills' => ['Administrasi'],
        ]));
        $candidate->applications()->create([
            'career_listing_id' => $appliedListing->id,
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'resume_path' => 'candidate-cvs/cv.pdf',
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.recommendations'))
            ->assertOk()
            ->assertSee('Admin Excel')
            ->assertSee('Admin Dokumen')
            ->assertDontSee('Admin Sudah Dilamar')
            ->assertSee('Posisi aktif diurutkan otomatis');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Admin Excel')
            ->assertSee('50% cocok');

        $this->assertDatabaseHas('job_recommendations', [
            'user_id' => $candidate->id,
            'career_listing_id' => $bestMatch->id,
            'match_score' => 100,
        ]);
        $this->assertDatabaseHas('job_recommendations', [
            'user_id' => $candidate->id,
            'career_listing_id' => $partialMatch->id,
            'match_score' => 50,
        ]);
        $this->assertDatabaseMissing('job_recommendations', [
            'user_id' => $candidate->id,
            'career_listing_id' => $appliedListing->id,
        ]);

        $candidate->candidateProfile()->update(['skills' => ['Pengelolaan dokumen']]);
        $this->get(route('candidate.recommendations'))
            ->assertOk()
            ->assertDontSee('Admin Excel')
            ->assertSee('Admin Dokumen');
        $this->assertDatabaseMissing('job_recommendations', [
            'user_id' => $candidate->id,
            'career_listing_id' => $bestMatch->id,
        ]);
        $this->assertDatabaseHas('job_recommendations', [
            'user_id' => $candidate->id,
            'career_listing_id' => $partialMatch->id,
            'match_score' => 50,
        ]);
    }

    public function test_hrd_can_promote_a_consented_candidate_and_manage_private_employee_archives(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();
        $candidate->candidateProfile()->create([
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();
        $contract = UploadedFile::fake()->createWithContent('kontrak.pdf', '%PDF-1.4 contract');

        $this->actingAs($hrd)->post(route('hrd.employees.promote', $candidate), [
            'job_title' => 'Staf Administrasi',
            'started_on' => '2026-12-01',
            'contract_end_on' => '2027-12-01',
            'contract_file' => $contract,
        ])->assertRedirect(route('hrd.employees.show', $candidate));

        $candidate->refresh();
        $this->assertSame('employee', $candidate->role);
        $record = $candidate->employeeRecord()->firstOrFail();
        $contractDocument = $record->documents()->firstOrFail();
        $this->assertSame('contract', $contractDocument->category);
        Storage::disk('local')->assertExists($contractDocument->file_path);
        $this->actingAs($hrd)->get(route('hrd.employees.show', $candidate))
            ->assertOk()
            ->assertSee('Staf Administrasi')
            ->assertSee('Unduh')
            ->assertSee('Unggah dokumen kerja');
        $this->get(route('hrd.employees.index'))
            ->assertOk()
            ->assertSee($candidate->name);

        $this->actingAs($candidate)->get(route('dashboard'))
            ->assertRedirect(route('employee.profile'));
        $this->actingAs($candidate->fresh())->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Arsip absensi', false)
            ->assertSee('Staf Administrasi');
        $this->get(route('employee.contracts'))->assertOk()->assertSee('Dokumen kontrak');
        $this->get(route('employee.insurance'))->assertOk()->assertSee('BPJS Kesehatan');
        $this->get(route('employee.profile'))->assertOk()->assertSee('Profil saya');
        $this->get(route('career.history'))->assertOk()->assertSee('Riwayat karier');
        $this->get(route('employee.documents.show', $contractDocument))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="kontrak.pdf"');

        $this->actingAs($hrd)->post(route('hrd.employees.documents.store', $candidate), [
            'category' => 'attendance',
            'title' => 'Absensi Desember 2026',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'file' => UploadedFile::fake()->createWithContent('absensi.pdf', '%PDF-1.4 attendance'),
        ])->assertRedirect(route('hrd.employees.show', $candidate));
        $attendance = $record->fresh()->documents()->where('category', 'attendance')->firstOrFail();

        $this->actingAs($candidate->fresh())->get(route('employee.documents.show', [
            'document' => $attendance,
            'download' => 1,
        ]))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="absensi.pdf"');
        $this->post(route('employee.corrections.store', $attendance), [
            'message' => 'Mohon periksa catatan tanggal 10 Desember.',
        ])->assertRedirect(route('employee.dashboard'));
        $correction = $record->fresh()->correctionRequests()->firstOrFail();
        $this->assertSame('pending', $correction->status);

        $this->actingAs($hrd)->put(route('hrd.employees.corrections.update', [
            'employee' => $candidate,
            'correction' => $correction,
        ]), [
            'status' => 'resolved',
            'hrd_response' => 'Data absensi sudah diperbarui.',
        ])->assertRedirect(route('hrd.employees.show', $candidate));
        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->id,
            'status' => 'resolved',
            'hrd_response' => 'Data absensi sudah diperbarui.',
            'responded_by_id' => $hrd->id,
        ]);
        $this->actingAs($candidate->fresh())->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Data absensi sudah diperbarui.');
    }

    public function test_candidate_without_privacy_consent_cannot_be_promoted_and_employee_documents_are_owner_scoped(): void
    {
        Storage::fake('local');
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();
        $candidate = User::factory()->create();

        $this->actingAs($hrd)->post(route('hrd.employees.promote', $candidate), [
            'job_title' => 'Staf',
            'started_on' => now()->toDateString(),
        ])->assertForbidden();
        $this->assertSame('candidate', $candidate->fresh()->role);

        $candidate->candidateProfile()->create([
            'privacy_consent_at' => now(),
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ]);
        $this->post(route('hrd.employees.promote', $candidate), [
            'job_title' => 'Staf',
            'started_on' => now()->toDateString(),
        ])->assertRedirect(route('hrd.employees.show', $candidate));
        $record = $candidate->fresh()->employeeRecord;
        $document = $record->documents()->create([
            'uploaded_by_id' => $hrd->id,
            'category' => 'attendance',
            'title' => 'Arsip uji',
            'file_path' => 'employee-documents/test.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $otherEmployee = User::factory()->create();
        $otherEmployee->forceFill(['role' => 'employee'])->save();
        $otherEmployee->employeeRecord()->create([
            'job_title' => 'Operator',
            'started_on' => now()->toDateString(),
        ]);
        $this->actingAs($otherEmployee)->get(route('employee.documents.show', $document))->assertNotFound();
        $this->actingAs($candidate->fresh())->post(route('jobs.apply', CareerListing::create($this->listingData())), [
            'cover_letter' => str_repeat('Lamaran pekerjaan ', 3),
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
        ])->assertForbidden();
    }

    public function test_employee_can_manage_own_profile_and_view_hrd_managed_bpjs_archive(): void
    {
        Storage::fake('local');
        $employee = User::factory()->create();
        $employee->forceFill(['role' => 'employee'])->save();
        $employee->employeeRecord()->create([
            'job_title' => 'Staf Administrasi',
            'started_on' => now()->subYear()->toDateString(),
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)->post(route('hrd.employees.documents.store', $employee), [
            'category' => 'bpjs',
            'title' => 'Kartu BPJS Kesehatan',
            'file' => UploadedFile::fake()->createWithContent('bpjs.pdf', '%PDF-1.4 bpjs'),
        ])->assertRedirect(route('hrd.employees.show', $employee));
        $document = $employee->fresh()->employeeRecord->documents()->firstOrFail();
        $this->assertSame('bpjs', $document->category);

        $this->actingAs($employee->fresh())->get(route('employee.insurance'))
            ->assertOk()
            ->assertSee('Kartu BPJS Kesehatan')
            ->assertSee('Unduh berkas');
        $this->get(route('employee.documents.show', $document))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="bpjs.pdf"');

        $profileData = [
            'phone' => '+628123456789',
            'location' => 'Semarang',
            'nik' => '1234567890123456',
            'birth_place' => 'Semarang',
            'birth_date' => '1995-08-03',
            'gender' => 'female',
            'address' => 'Jl. Contoh No. 10',
            'photo' => UploadedFile::fake()->createWithContent(
                'employee-photo.jpg',
                file_get_contents(public_path('images/pka-logo.jpeg')),
            ),
        ];
        $this->actingAs($employee->fresh())->put(route('employee.profile.update'), $profileData)
            ->assertForbidden();
        $this->post(route('employee.profile.verify'), ['edit_password' => 'password'])
            ->assertRedirect(route('employee.profile'));
        $this->put(route('employee.profile.update'), $profileData)
            ->assertRedirect(route('employee.profile'));
        $this->assertSame('1234567890123456', $employee->fresh()->candidateProfile->nik);
        $this->assertNotNull($employee->fresh()->candidateProfile->photo_path);
        Storage::disk('local')->assertExists($employee->fresh()->candidateProfile->photo_path);
        $this->assertNotSame(
            '1234567890123456',
            DB::table('candidate_profiles')->where('user_id', $employee->id)->value('nik'),
        );

        $this->actingAs($employee->fresh())->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Foto profil '.$employee->name)
            ->assertSee('Edit profil')
            ->assertSee('Keamanan akun &amp; keluar', false)
            ->assertSee(route('employee.profile.photo'));
        $this->get(route('dashboard'))->assertRedirect(route('employee.profile'));

        $this->post(route('employee.profile.verify'), ['edit_password' => 'wrong-password'])
            ->assertSessionHasErrors('edit_password');
        $this->post(route('employee.profile.verify'), ['edit_password' => 'password'])
            ->assertRedirect(route('employee.profile'));
        $this->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Simpan profil')
            ->assertSee('Hapus foto profil');
        $this->get(route('employee.profile.photo'))->assertOk();

        $this->put(route('employee.profile.update'), [
            'phone' => '',
            'location' => '',
            'nik' => '',
            'birth_place' => '',
            'birth_date' => '',
            'gender' => '',
            'address' => '',
            'remove_photo' => '1',
        ])->assertRedirect(route('employee.profile'));
        $this->assertNull($employee->fresh()->candidateProfile->nik);
        $this->assertSame('employee', $employee->fresh()->role);
        $this->assertNull($employee->fresh()->candidateProfile->photo_path);

        $profileResponse = $this->get(route('employee.profile'))
            ->assertOk()
            ->assertSee('Keamanan akun &amp; keluar', false)
            ->assertSee('Keluar dari akun');
        $this->assertSame(1, substr_count($profileResponse->getContent(), 'action="'.route('logout').'"'));

        $this->post(route('logout'))->assertSessionHasErrors('current_password');
        $this->post(route('logout'), ['current_password' => 'password'])->assertRedirect(route('home'));
        $this->assertGuest();

        $this->actingAs($hrd)->put(route('hrd.employees.documents.update', ['employee' => $employee, 'document' => $document]), [
            'category' => 'bpjs_tk',
            'title' => 'Arsip BPJS TK',
        ])->assertRedirect(route('hrd.employees.show', $employee));
        $this->actingAs($employee->fresh())->get(route('employee.insurance'))
            ->assertOk()
            ->assertSee('Arsip BPJS TK')
            ->assertSee('BPJS Ketenagakerjaan');

        $this->actingAs($hrd)->delete(route('hrd.employees.documents.destroy', ['employee' => $employee, 'document' => $document]))
            ->assertRedirect(route('hrd.employees.show', $employee));
        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        $this->assertDatabaseHas('career_history_events', [
            'user_id' => $employee->id,
            'event_type' => 'employee_document_deleted',
        ]);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_terminated_employee_keeps_career_history_but_loses_employee_menu_access(): void
    {
        $employee = User::factory()->create();
        $employee->forceFill(['role' => 'employee'])->save();
        $record = $employee->employeeRecord()->create([
            'job_title' => 'Staf',
            'started_on' => now()->subYear()->toDateString(),
        ]);
        $hrd = User::factory()->create();
        $hrd->forceFill(['role' => 'hrd'])->save();

        $this->actingAs($hrd)->post(route('hrd.employees.end-contract', $employee), [
            'terminated_on' => today()->toDateString(),
            'confirm_termination' => '1',
        ])->assertRedirect(route('hrd.employees.show', $employee));

        $this->actingAs($employee->fresh())->get(route('employee.contracts'))->assertForbidden();
        $this->get(route('dashboard'))->assertRedirect(route('career.history'));
        $this->get(route('career.history'))
            ->assertOk()
            ->assertSee('Hubungan kerja berakhir')
            ->assertSee('Riwayat karier');
        $this->assertNotNull($record->fresh()->terminated_on);
    }

    public function test_candidate_photo_position_is_saved_and_rendered_on_profile(): void
    {
        $candidate = User::factory()->create();
        $this->actingAs($candidate)->put(route('profile.update'), [
            'privacy_consent' => '1',
            'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            'photo_position_x' => 22,
            'photo_position_y' => 71,
        ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('candidate_profiles', [
            'user_id' => $candidate->id,
            'photo_position_x' => 22,
            'photo_position_y' => 71,
        ]);
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('value="22"', false)
            ->assertSee('value="71"', false);
    }

    private function listingData(array $overrides = []): array
    {
        return [
            'slug' => 'staff-administrasi',
            'title' => 'Staff Administrasi',
            'department' => 'Administrasi',
            'location' => 'Semarang, Jawa Tengah',
            'employment_type' => 'Full-time',
            'workplace_mode' => 'On-site',
            'description' => 'Contoh deskripsi posisi untuk kebutuhan pengujian.',
            'requirements' => ['Pendidikan minimal SMA/SMK atau sederajat', 'Mampu menggunakan Microsoft Excel dan aplikasi perkantoran', 'Teliti, terorganisir, dan komunikatif'],
            'responsibilities' => ['Mengelola dokumen dan data administrasi'],
            'matching_skills' => ['Administrasi', 'Microsoft Excel', 'Pengelolaan dokumen'],
            'deadline' => now()->addDays(30)->toDateString(),
            'status' => 'published',
            'is_featured' => false,
            'is_sample' => true,
            ...$overrides,
        ];
    }

    private function fakeTurnstileSuccess(): void
    {
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'hostname' => 'localhost',
            ]),
        ]);
    }
}
