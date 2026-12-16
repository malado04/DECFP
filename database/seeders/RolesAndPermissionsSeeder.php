<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // 1️⃣ Créer les rôles
        $roles = [
            'super-admin', 'ministere', 'regional-admin',
            'centre-admin', 'secretaire', 'jury', 'lecteur', 'etudiant',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // 2️⃣ Créer les permissions
        $permissions = [
            'manage exams',
            'view results',
            'manage users',
            'manage candidates',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 3️⃣ Assigner des permissions aux rôles
        Role::where('name', 'super-admin')->first()->givePermissionTo(Permission::all());
        Role::where('name', 'ministere')->first()->givePermissionTo(['manage exams', 'view results']);
        Role::where('name', 'regional-admin')->first()->givePermissionTo(['manage exams', 'view results']);
        Role::where('name', 'centre-admin')->first()->givePermissionTo(['manage candidates']);
        Role::where('name', 'secretaire')->first()->givePermissionTo(['manage candidates']);
        Role::where('name', 'jury')->first()->givePermissionTo(['view results']);
        Role::where('name', 'lecteur')->first()->givePermissionTo(['view results']);
        Role::where('name', 'etudiant')->first()->givePermissionTo(['view results']);

        // Les comptes de démonstration sont créés par DatabaseSeeder (hors production).
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command?->info('Rôles et permissions créés.');
    }
}
