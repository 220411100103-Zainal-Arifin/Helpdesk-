<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users', ['users' => User::orderBy('name')->paginate(15)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        $user = new User($data);
        $user->role = $data['role'];
        $user->save();

        return back()->with('success', 'Pengguna ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, 'Tidak bisa mengubah peran sendiri.');

        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);

        $user->role = $data['role'];
        $user->save();

        if ($user->role !== Role::Technician) {
            $user->releaseTickets();
        }

        return back()->with('success', 'Peran diperbarui.');
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, 'Tidak bisa menonaktifkan akun sendiri.');

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->releaseTickets();
            $user->tokens()->delete(); // baris baru
        }

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }
}
