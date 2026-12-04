<?php

namespace Database\Seeders;

use App\Models\CareerListing;
use Illuminate\Database\Seeder;

class RecruitmentListingsSeeder extends Seeder
{
    public function run(): void
    {
        $pharmaRoles = [
            [
                'slug' => 'spv-produksi',
                'title' => 'SPV Produksi',
                'department' => 'Produksi Farmasi',
                'education' => 'D3/S1 Farmasi atau Kimia',
                'skills' => ['Farmasi', 'Kimia', 'Produksi', 'Kepemimpinan'],
            ],
            [
                'slug' => 'analis-qc',
                'title' => 'Analis QC',
                'department' => 'Quality Control',
                'education' => 'D3/S1 Farmasi atau Kimia',
                'skills' => ['Farmasi', 'Kimia', 'Quality Control', 'Analisis'],
            ],
            [
                'slug' => 'ipqa',
                'title' => 'IPQA',
                'department' => 'Quality Assurance',
                'education' => 'D3/S1 Farmasi atau Kimia',
                'skills' => ['Farmasi', 'Kimia', 'IPQA', 'Quality Assurance'],
            ],
            [
                'slug' => 'maintenance-farmasi',
                'title' => 'Maintenance',
                'department' => 'Maintenance',
                'education' => 'SMK Mesin atau SMK Farmasi',
                'skills' => ['Maintenance', 'Mesin', 'Farmasi'],
            ],
            [
                'slug' => 'operator-granulasi',
                'title' => 'Operator Granulasi',
                'department' => 'Produksi Farmasi',
                'education' => 'SMK Mesin atau SMK Farmasi',
                'skills' => ['Granulasi', 'Mesin', 'Farmasi', 'Produksi'],
            ],
            [
                'slug' => 'operator-kemas',
                'title' => 'Operator Kemas',
                'department' => 'Produksi Farmasi',
                'education' => 'SMK Mesin atau SMK Farmasi',
                'skills' => ['Pengemasan', 'Mesin', 'Farmasi', 'Produksi'],
            ],
        ];

        foreach ($pharmaRoles as $role) {
            CareerListing::firstOrCreate(
                ['slug' => $role['slug']],
                [
                    'title' => $role['title'],
                    'department' => $role['department'],
                    'location' => 'Semarang',
                    'employment_type' => 'Full-time',
                    'workplace_mode' => 'On-site',
                    'description' => $role['title'].' untuk penempatan di Semarang. Posisi ini mensyaratkan pendidikan '.$role['education'].', pengalaman minimal 1 tahun di bidang farmasi, serta kesediaan bekerja dalam 3 shift. Tanggung jawab rinci akan dikonfirmasi saat proses seleksi.',
                    'image_path' => 'images/jobs/farmasi-positions.jpeg',
                    'requirements' => [
                        'Pria atau wanita.',
                        'Pendidikan minimal '.$role['education'].'.',
                        'Memiliki pengalaman di bidang farmasi minimal 1 tahun.',
                        'Bersedia bekerja dalam 3 shift.',
                        'Bersedia ditempatkan di Semarang.',
                    ],
                    'responsibilities' => [
                        'Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.',
                    ],
                    'matching_skills' => $role['skills'],
                    'deadline' => null,
                    'salary_min' => null,
                    'salary_max' => null,
                    'status' => 'published',
                    'is_featured' => false,
                    'is_sample' => false,
                ],
            );
        }

        CareerListing::firstOrCreate(
            ['slug' => 'staff-administrasi-finance'],
            [
                'title' => 'Staff Administrasi & Finance',
                'department' => 'Administrasi & Finance',
                'location' => 'Semarang (Tambakaji)',
                'employment_type' => 'Full-time',
                'workplace_mode' => 'On-site',
                'description' => 'Mendukung pekerjaan administrasi dan finance perusahaan di Tambakaji, Semarang. Kualifikasi mencakup kemampuan Microsoft Excel dan Word serta pemahaman pencatatan transaksi, pengarsipan dokumen, dan administrasi keuangan.',
                'image_path' => 'images/jobs/administrasi-finance.jpeg',
                'requirements' => [
                    'Pendidikan minimal SMK; D3/S1 lebih diutamakan.',
                    'Memiliki pengalaman di bidang administrasi/finance.',
                    'Teliti, rapi, komunikatif, dan bertanggung jawab.',
                    'Mampu mengoperasikan Microsoft Excel dan Word.',
                    'Memahami pencatatan transaksi, pengarsipan dokumen, serta administrasi keuangan.',
                    'Mampu bekerja sama dalam tim.',
                ],
                'responsibilities' => [
                    'Rincian tanggung jawab harian akan dikonfirmasi pada tahap seleksi.',
                ],
                'matching_skills' => ['Administrasi', 'Finance', 'Microsoft Excel', 'Microsoft Word', 'Pencatatan transaksi', 'Pengarsipan'],
                'deadline' => null,
                'salary_min' => null,
                'salary_max' => null,
                'status' => 'published',
                'is_featured' => false,
                'is_sample' => false,
            ],
        );

        $furnitureRoles = [
            [
                'slug' => 'operator-sprayman',
                'title' => 'Operator Sprayman',
                'skills' => ['Sprayman', 'Finishing', 'Mixing warna', 'Industri mebel'],
            ],
            [
                'slug' => 'operator-sample-maker-finishing',
                'title' => 'Operator Sample Maker Finishing',
                'skills' => ['Sample maker', 'Finishing', 'Setting warna', 'Industri mebel'],
            ],
        ];

        foreach ($furnitureRoles as $role) {
            CareerListing::firstOrCreate(
                ['slug' => $role['slug']],
                [
                    'title' => $role['title'],
                    'department' => 'Produksi Mebel',
                    'location' => 'Semarang',
                    'employment_type' => 'Full-time',
                    'workplace_mode' => 'On-site',
                    'description' => $role['title'].' untuk penempatan di Semarang. Pengalaman kerja di bidang mebel minimal 1 tahun dibutuhkan; kemampuan setting dan mixing warna diutamakan.',
                    'image_path' => 'images/jobs/operator-mebel.jpeg',
                    'requirements' => [
                        'Pria.',
                        'Usia maksimal 45 tahun sesuai informasi pada poster.',
                        'Diutamakan mampu melakukan setting dan mixing warna.',
                        'Pengalaman di bidang mebel minimal 1 tahun.',
                        'Bersedia ditempatkan di Semarang.',
                    ],
                    'responsibilities' => [
                        'Rincian tanggung jawab dan target posisi akan dijelaskan pada tahap seleksi.',
                    ],
                    'matching_skills' => $role['skills'],
                    'deadline' => null,
                    'salary_min' => null,
                    'salary_max' => null,
                    'status' => 'published',
                    'is_featured' => false,
                    'is_sample' => false,
                ],
            );
        }
    }
}
