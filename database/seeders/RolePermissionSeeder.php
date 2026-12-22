<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissionsByModule = [
            'akun' => [
                'users.view',
                'users.create',
                'users.edit',
                'users.delete',
                'roles.view',
                'roles.manage',
            ],

            'master' => [
                'master.cabang.view',
                'master.cabang.manage',
                'master.paket.view',
                'master.paket.manage',
                'master.komponen_hpp.view',
                'master.komponen_hpp.manage',
            ],

            'pengajuan_hpp' => [
                'pengajuan.view',
                'pengajuan.create',
                'pengajuan.edit',
                'pengajuan.delete',
                'pengajuan.antrean.view',
                'hpp.view',
                'hpp.create',
                'hpp.edit',
                'hpp.duplicate',
                'hpp.revisi',
                'hpp.submit',
            ],

            'approval' => [
                'approval.view',
                'approval.decide',
                'approval.export_pdf',
            ],

            'keberangkatan' => [
                'katalog.view',
                'keberangkatan.view',
                'keberangkatan.manage',
            ],

            'booking' => [
                'booking.view',
                'booking.create',
                'booking.edit',
                'booking.cancel',
                'booking.pindah_keberangkatan',
            ],

            'jamaah' => [
                'jamaah.view',
                'jamaah.view_sensitive',
                'jamaah.create',
                'jamaah.edit',
                'jamaah.import_excel',
            ],

            'pembayaran' => [
                'pembayaran.view',
                'pembayaran.create',
                'pembayaran.verify',
                'pembayaran.invoice_pdf',
                'piutang.view',
                'perjanjian.manage',
            ],

            'vendor' => [
                'vendor.kebutuhan.view',
                'vendor.kebutuhan.manage',
                'vendor.tagihan.view',
                'vendor.tagihan.manage',
            ],

            'dokumen' => [
                'dokumen.view',
                'dokumen.upload',
                'dokumen.verify',
            ],

            'operasional' => [
                'operasional.tiket.view',
                'operasional.tiket.manage',
                'operasional.rooming.view',
                'operasional.rooming.manage',
                'operasional.visa.view',
                'operasional.visa.manage',
                'operasional.layanan.manage',
            ],

            'saudi' => [
                'saudi.grup.view',
                'saudi.qr.manage',
                'saudi.absensi.scan',
                'saudi.rooming.manage',
                'saudi.incident.view',
                'saudi.incident.manage',
                'saudi.airport.manage',
                'saudi.bagasi.manage',
                'saudi.tl_checklist.manage',
                'saudi.transport.manage',
                'saudi.itinerary.manage',
                'saudi.pengumuman.manage',
            ],

            'laporan' => [
                'dashboard.eksekutif.view',
                'tugas.view',
                'tugas.manage',
                'laporan.penjualan.view',
                'laporan.keuangan.view',
                'laporan.operasional.view',
                'laporan.export',
                'notifikasi.kirim',
            ],
        ];

        $allPermissions = [];
        foreach ($permissionsByModule as $permissions) {
            foreach ($permissions as $permissionName) {
                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
                $allPermissions[] = $permissionName;
            }
        }

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions($allPermissions);

        $direktur = Role::firstOrCreate(['name' => 'Direktur', 'guard_name' => 'web']);
        $direktur->syncPermissions($allPermissions);

        $marketing = Role::firstOrCreate(['name' => 'Marketing', 'guard_name' => 'web']);
        $marketing->syncPermissions([
            'master.cabang.view', 'master.paket.view',
            'pengajuan.view', 'pengajuan.create', 'pengajuan.edit', 'pengajuan.delete',
            'katalog.view', 'keberangkatan.view',
            'booking.view', 'booking.create', 'booking.edit', 'booking.cancel', 'booking.pindah_keberangkatan',
            'jamaah.view', 'jamaah.create', 'jamaah.edit', 'jamaah.import_excel',
            'pembayaran.view', 'pembayaran.create', 'pembayaran.invoice_pdf', 'perjanjian.manage',
            'dokumen.view', 'dokumen.upload',
            'tugas.view', 'laporan.penjualan.view', 'notifikasi.kirim',
        ]);

        $produksi = Role::firstOrCreate(['name' => 'Produksi', 'guard_name' => 'web']);
        $produksi->syncPermissions([
            'master.paket.view', 'master.paket.manage',
            'master.komponen_hpp.view', 'master.komponen_hpp.manage',
            'pengajuan.view', 'pengajuan.antrean.view',
            'hpp.view', 'hpp.create', 'hpp.edit', 'hpp.duplicate', 'hpp.revisi', 'hpp.submit',
            'approval.view',
            'katalog.view', 'keberangkatan.view',
            'tugas.view', 'tugas.manage',
        ]);

        $keuangan = Role::firstOrCreate(['name' => 'Keuangan', 'guard_name' => 'web']);
        $keuangan->syncPermissions([
            'master.cabang.view', 'master.komponen_hpp.view',
            'hpp.view', 'approval.view', 'approval.export_pdf',
            'keberangkatan.view', 'booking.view',
            'jamaah.view', 'jamaah.view_sensitive',
            'pembayaran.view', 'pembayaran.create', 'pembayaran.verify', 'pembayaran.invoice_pdf',
            'piutang.view', 'perjanjian.manage',
            'vendor.kebutuhan.view', 'vendor.tagihan.view', 'vendor.tagihan.manage',
            'dashboard.eksekutif.view', 'tugas.view',
            'laporan.penjualan.view', 'laporan.keuangan.view', 'laporan.export',
        ]);

        $layananAdmin = Role::firstOrCreate(['name' => 'Layanan Admin', 'guard_name' => 'web']);
        $layananAdmin->syncPermissions([
            'katalog.view', 'keberangkatan.view', 'keberangkatan.manage',
            'booking.view', 'booking.edit',
            'jamaah.view', 'jamaah.view_sensitive', 'jamaah.edit', 'jamaah.import_excel',
            'pembayaran.view', 'perjanjian.manage',
            'dokumen.view', 'dokumen.upload', 'dokumen.verify',
            'operasional.visa.view', 'operasional.visa.manage',
            'tugas.view', 'tugas.manage', 'notifikasi.kirim',
        ]);

        $layananOps = Role::firstOrCreate(['name' => 'Layanan Operasional', 'guard_name' => 'web']);
        $layananOps->syncPermissions([
            'master.paket.view',
            'katalog.view', 'keberangkatan.view', 'keberangkatan.manage',
            'booking.view', 'jamaah.view', 'jamaah.view_sensitive',
            'vendor.kebutuhan.view', 'vendor.kebutuhan.manage',
            'dokumen.view',
            'operasional.tiket.view', 'operasional.tiket.manage',
            'operasional.rooming.view', 'operasional.rooming.manage',
            'operasional.visa.view', 'operasional.visa.manage',
            'operasional.layanan.manage',
            'saudi.grup.view', 'saudi.qr.manage', 'saudi.itinerary.manage',
            'tugas.view', 'tugas.manage', 'laporan.operasional.view', 'laporan.export',
        ]);

        $petugasSaudi = Role::firstOrCreate(['name' => 'Petugas Saudi', 'guard_name' => 'web']);
        $petugasSaudi->syncPermissions([
            'keberangkatan.view', 'jamaah.view',
            'operasional.tiket.view', 'operasional.rooming.view',
            'saudi.grup.view',
            'saudi.qr.manage',
            'saudi.absensi.scan',
            'saudi.rooming.manage',
            'saudi.incident.view', 'saudi.incident.manage',
            'saudi.airport.manage',
            'saudi.bagasi.manage',
            'saudi.tl_checklist.manage',
            'saudi.transport.manage',
            'saudi.itinerary.manage',
            'saudi.pengumuman.manage',
            'tugas.view',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
