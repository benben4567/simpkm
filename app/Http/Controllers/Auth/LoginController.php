<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('auth.login2');
    }

    protected function credentials(Request $request)
    {
        return [
            'username' => request()->username,
            'password' => request()->password,
            'status' => 'aktif'
        ];
    }
    
    public function username()
    {
        return 'username';
    }

    // Akun lama berpassword default (= username/NIM/NIDN): wajib ganti password sebelum memakai sistem.
    protected function authenticated(Request $request, $user)
    {
        if (\Illuminate\Support\Facades\Hash::check($user->username, $user->password)) {
            $request->session()->put('must_change_password', true);
        }
    }
}
