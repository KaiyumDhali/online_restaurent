<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class SessionController extends Controller {
    public function form(){return view('login');}
    public function login(Request $r){
        $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
        if(!Auth::attempt($data)) throw ValidationException::withMessages(['email'=>'Login failed.']);
        $r->session()->regenerate();
        return redirect()->route('home');
    }
    public function logout(Request $r){Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect()->route('login');}
}