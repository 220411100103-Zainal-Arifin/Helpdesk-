<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('account.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);

        // sesi di perangkat lain otomatis keluar (middleware auth.session)
        $request->user()->forceFill(['password' => $data['password']])->save();
        $request->session()->regenerate();

        return back()->with('success', 'Password diperbarui.');
    }
}
