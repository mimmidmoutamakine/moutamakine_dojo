<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles', 'teacher')->orderBy('name')->paginate(20);
        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles            = Role::orderBy('name')->pluck('name');
        $availableTeachers = Teacher::whereNull('user_id')->orderBy('full_name')->get();
        return view('users.create', compact('roles', 'availableTeachers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email',
            'password'   => 'required|string|min:6|confirmed',
            'phone'      => 'nullable|string|max:30',
            'role'       => 'required|in:admin,teacher,staff',
            'teacher_id' => 'nullable|exists:teachers,id',
        ]);

        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'phone'      => $data['phone'] ?? null,
            'is_active'  => true,
            'teacher_id' => $data['role'] === 'teacher' ? ($data['teacher_id'] ?? null) : null,
        ]);

        $user->assignRole($data['role']);

        // Link back on teacher record
        if ($user->teacher_id) {
            Teacher::find($user->teacher_id)?->update(['user_id' => $user->id]);
        }

        return redirect()->route('users.index')->with('success', "Utilisateur «{$user->name}» créé.");
    }

    public function edit(User $user)
    {
        $roles             = Role::orderBy('name')->pluck('name');
        $availableTeachers = Teacher::whereNull('user_id')->orderBy('full_name')->get();
        // Also include the currently linked teacher even if already linked
        if ($user->teacher_id) {
            $linked = Teacher::find($user->teacher_id);
            if ($linked && !$availableTeachers->contains('id', $linked->id)) {
                $availableTeachers = $availableTeachers->prepend($linked);
            }
        }
        return view('users.create', compact('user', 'roles', 'availableTeachers'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email,'.$user->id,
            'password'   => 'nullable|string|min:6|confirmed',
            'phone'      => 'nullable|string|max:30',
            'role'       => 'required|in:admin,teacher,staff',
            'teacher_id' => 'nullable|exists:teachers,id',
            'is_active'  => 'boolean',
        ]);

        $payload = [
            'name'       => $data['name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'] ?? null,
            'is_active'  => $request->boolean('is_active', true),
            'teacher_id' => $data['role'] === 'teacher' ? ($data['teacher_id'] ?? null) : null,
        ];
        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        // Unlink old teacher
        if ($user->teacher_id && $user->teacher_id !== ($data['teacher_id'] ?? null)) {
            Teacher::find($user->teacher_id)?->update(['user_id' => null]);
        }

        $user->update($payload);
        $user->syncRoles([$data['role']]);

        // Link new teacher
        if ($user->teacher_id) {
            Teacher::find($user->teacher_id)?->update(['user_id' => $user->id]);
        }

        return redirect()->route('users.index')->with('success', "Utilisateur mis à jour.");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', "Vous ne pouvez pas supprimer votre propre compte.");
        }

        // Unlink teacher
        if ($user->teacher_id) {
            Teacher::find($user->teacher_id)?->update(['user_id' => null]);
        }

        $user->delete();
        return back()->with('success', "Utilisateur supprimé.");
    }

    /** Toggle active status via AJAX/form */
    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Impossible de désactiver votre propre compte.');
        }
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', $user->fresh()->is_active ? 'Compte activé.' : 'Compte désactivé.');
    }
}
