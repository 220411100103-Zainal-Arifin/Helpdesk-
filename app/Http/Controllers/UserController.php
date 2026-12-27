<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
            'password' => 'required|string|min:8',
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

        // lepaskan tiket yang masih terbuka jika tidak lagi menjadi teknisi
        if ($user->role !== Role::Technician) {
            Ticket::where('technician_id', $user->id)
                ->whereNotIn('status', ['closed', 'cancelled'])
                ->update(['technician_id' => null, 'assigned_at' => null]);
        }

        return back()->with('success', 'Peran diperbarui.');
    }
}
