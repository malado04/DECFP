<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;

/**
 * Consultation des rôles (gérés par les seeders, pas éditables en ligne).
 */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function show(Role $role)
    {
        $role->load('permissions');
        $users = $role->users()->with('centre')->orderBy('name')->paginate(25);

        return view('admin.roles.show', compact('role', 'users'));
    }
}
