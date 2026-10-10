<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Rbac\KatalogIzin;
use App\Support\Rbac\RoleBawaan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seed idempoten katalog permission dan role bawaan. Aman dijalankan ulang; tidak menghapus
 * role atau izin tambahan yang dibuat admin, tetapi menyelaraskan izin role sistem dengan default.
 */
class RbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (KatalogIzin::semua() as $kode => $deskripsi) {
                Permission::query()->updateOrCreate(['kode' => $kode], ['deskripsi' => $deskripsi]);
            }

            $idPermission = Permission::query()->pluck('id_permission', 'kode');

            foreach (RoleBawaan::semua() as $kode => $def) {
                $role = Role::query()->updateOrCreate(
                    ['kode' => $kode],
                    ['nama' => $def['nama'], 'deskripsi' => $def['deskripsi'], 'sistem' => true],
                );

                DB::table('role_permission')->where('id_role', $role->id_role)->delete();

                $baris = [];
                foreach ($def['izin'] as $kodeIzin => $lingkup) {
                    $baris[] = [
                        'id_role' => $role->id_role,
                        'id_permission' => $idPermission[$kodeIzin],
                        'lingkup' => $lingkup,
                    ];
                }
                DB::table('role_permission')->insert($baris);
            }
        });
    }
}
