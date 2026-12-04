<?php

namespace Database\Seeders;

use App\Models\CareerListing;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (filter_var(env('RESET_USER_PASSWORDS', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(ResetPasswordsSeeder::class);
        }

        if (filter_var(env('IMPORT_DB_DUMP', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(ImportDumpSeeder::class);

            return;
        }

        $listings = [
            [
                'slug' => 'staff-administrasi-demo',
                'title' => 'Staff Administrasi',
                'department' => 'Administrasi',
                'location' => 'Semarang, Jawa Tengah',
                'employment_type' => 'Full-time',
                'workplace_mode' => 'On-site',
                'description' => 'Contoh posisi untuk pratinjau portal. Peran ini membantu memastikan dokumentasi dan administrasi operasional berjalan teratur. Silakan ganti uraian ini dengan informasi resmi sebelum website dipublikasikan.',
                'requirements' => ['Pendidikan minimal SMA/SMK atau sederajat', 'Mampu menggunakan Microsoft Excel dan aplikasi perkantoran', 'Teliti, terorganisir, dan komunikatif'],
                'responsibilities' => ['Mengelola dokumen dan data administrasi', 'Membantu penyusunan laporan rutin', 'Berkoordinasi dengan tim terkait'],
                'matching_skills' => ['Administrasi', 'Microsoft Excel', 'Pengelolaan dokumen', 'Komunikasi', 'Ketelitian'],
                'is_featured' => true,
            ],
            [
                'slug' => 'staf-operasional-demo',
                'title' => 'Staf Operasional',
                'department' => 'Operasional',
                'location' => 'Semarang, Jawa Tengah',
                'employment_type' => 'Full-time',
                'workplace_mode' => 'On-site',
                'description' => 'Contoh posisi untuk pratinjau portal. Peran ini mendukung koordinasi kegiatan operasional harian dan pencatatan proses kerja. Detail pekerjaan ini bukan informasi rekrutmen resmi.',
                'requirements' => ['Mampu berkomunikasi dan bekerja sama dalam tim', 'Mampu membuat pencatatan kerja yang rapi', 'Bersedia bekerja di area Semarang'],
                'responsibilities' => ['Membantu koordinasi kegiatan operasional', 'Menyusun catatan dan laporan kegiatan', 'Menjaga komunikasi antarbagian'],
                'matching_skills' => ['Operasional', 'Koordinasi', 'Komunikasi', 'Pencatatan', 'Kerja tim'],
                'is_featured' => false,
            ],
            [
                'slug' => 'customer-service-demo',
                'title' => 'Customer Service',
                'department' => 'Layanan Pelanggan',
                'location' => 'Semarang, Jawa Tengah',
                'employment_type' => 'Contract',
                'workplace_mode' => 'On-site',
                'description' => 'Contoh posisi untuk pratinjau portal. Peran ini berfokus pada komunikasi yang ramah dan tindak lanjut pertanyaan pelanggan. Silakan sesuaikan dengan kebutuhan rekrutmen perusahaan.',
                'requirements' => ['Komunikatif dan berorientasi pada layanan', 'Mampu menangani pertanyaan dengan sopan', 'Mampu menggunakan aplikasi perkantoran dasar'],
                'responsibilities' => ['Menanggapi pertanyaan dan kebutuhan pelanggan', 'Mencatat permintaan serta tindak lanjut', 'Berkoordinasi untuk menyelesaikan kendala'],
                'matching_skills' => ['Customer service', 'Komunikasi', 'Microsoft Office', 'Penanganan pelanggan', 'Administrasi'],
                'is_featured' => false,
            ],
        ];

        foreach ($listings as $listing) {
            CareerListing::updateOrCreate(
                ['slug' => $listing['slug']],
                [
                    ...$listing,
                    'deadline' => now()->addDays(30)->toDateString(),
                    'status' => 'draft',
                    'is_sample' => true,
                ],
            );
        }

        $this->call(RecruitmentListingsSeeder::class);
    }
}
