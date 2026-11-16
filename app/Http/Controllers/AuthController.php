<?php

namespace App\Http\Controllers;

use App\Support\Pesan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    //


    public function form()
    {
        return view('auth.login');
    }

    public function login(request $r)
    {
        $r->validate(
            ['akun' => 'required', 'password' => 'required' ],
            Pesan::WAJIB,
            ['akun' => 'Akun', 'password' => 'password']
        );

        if(! Auth::attempt(['akun'=>$r->akun, 'password'=>$r->password])){
           return back()->withInput($r->only('akun'))
           ->with(['banner' => 'Akun atau password salah.']);
        }
        
        $r->session()->regenerate();

        $user = Auth::user();
        if(Auth::user()->role === 'pelanggan'){     //pelanggan membuka sistem lewat apk 
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return redirect()->route('login')
            ->with('banner','Anda tidak memiliki akses difitur ini.');
        }

        return redirect()->route($user->beranda());
    }

    public function logout(request $r){
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function formPassword(){
        return view ('auth.password');
    }

    public function simpanPassword(request $r){
        $r -> validate(
            [
                'password_lama'=>'required',
                'password_baru'=>'required|min:8|confirmend',
                'password_baru_confirmation'=>'required'
            ],
            Pesan::WAJIB +[
                'password_baru.min' => 'Password minimal 8 karakter.',
                'password_baru.confirmation' => 'Konfirmasi password tidak sama.',
            ],
            [
                'password_lama' =>'Password lama',
                'password-baru' =>'Password baru',
                'password_baru_confirmation' =>'Konfirmasi Password'
            ]
        );
        if (! Hash::check($r->password_lama, $r->user()->password)){
            return back()->withErrors(['passwoord_lama'=>'Password lama salah.']);
        }

        $r->user()->update(['password' => 'password lama salah.']);
        return back()->with('toast', 'Password berhasil diubah.');
    }
}
