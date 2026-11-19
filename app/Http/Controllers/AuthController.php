<?php

namespace App\Http\Controllers;

use App\Support\Pesan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    //


    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $r->validate(
            ['akun' => 'required', 'password' => 'required'],
            Pesan::WAJIB,
            ['akun' => 'Akun', 'password' => 'password']
        );

        if (! Auth::attempt(['akun' => $r->akun, 'password' => $r->password])) {
            return back()->withInput($r->only('akun'))
                ->with(['banner' => 'Akun atau password salah.']);
        }

        $r->session()->regenerate();

        $role = Auth::user()->role;
        //pelanggan membuka sistem lewat apk 
        if (Auth::user()->role === 'pelanggan') {     
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return redirect()->route('login')
                ->with('banner', 'Anda tidak memiliki akses ke fitur ini.');
        }
        // manager membuka halaman manager
        if ($role === 'manager') {
            return redirect()->route('manager.menu');
        }

        // kasir membuka halaman kasir
        return redirect()->route('kasir.pesanan');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function formPassword()
    {
        return view('auth.password');
    }

    public function simpanPassword(Request $r)
    {
        $r->validate(
            [
                'password_lama' => 'required',
                'password_baru' => 'required|min:8|confirmed|different:password_lama',
                'password_baru_confirmation' => 'required'
            ],
            Pesan::WAJIB + [
                'password_baru.min' => 'Password minimal 8 karakter.',
                'password_baru.confirmed' => 'Konfirmasi password tidak sama.',
                'password_baru.different' => 'Password baru harus berbeda dari password lama.',
            ],
            [
                'password_lama' => 'Password lama',
                'password_baru' => 'Password baru',
                'password_baru_confirmation' => 'Konfirmasi Password'
            ]
        );
        if (! Hash::check($r->password_lama, $r->user()->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        $r->user()->update(['password' => $r->password_baru]);
        return back()->with('toast', 'Password berhasil diubah.');
    }
}
