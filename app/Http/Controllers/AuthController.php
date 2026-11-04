<?php
namespace App\Http\Controllers;
use App\Models\User;use Illuminate\Http\{RedirectResponse,Request};use Illuminate\Support\Facades\{Auth,Hash};use Illuminate\Validation\Rules\Password;use Illuminate\View\View;
class AuthController extends Controller {
 public function showRegister():View{return view('auth.register');}
 public function register(Request $r):RedirectResponse{$d=$r->validate(['name'=>['required','string','max:120'],'email'=>['required','email','max:190','unique:users,email'],'phone'=>['nullable','string','max:30'],'password'=>['required','confirmed',Password::min(10)->letters()->numbers()]]);$u=User::create(['name'=>$d['name'],'email'=>strtolower($d['email']),'phone'=>$d['phone']??null,'password'=>Hash::make($d['password'])]);Auth::login($u);$r->session()->regenerate();return redirect()->intended(route('account.index'))->with('success','Your SabziCart account is ready.');}
 public function showLogin():View{return view('auth.login');}
 public function login(Request $r):RedirectResponse{$d=$r->validate(['email'=>['required','email'],'password'=>['required','string']]);if(!Auth::attempt(['email'=>strtolower($d['email']),'password'=>$d['password']],$r->boolean('remember')))return back()->withErrors(['email'=>'These credentials do not match our records.'])->onlyInput('email');$r->session()->regenerate();return redirect()->intended(route('account.index'));}
 public function logout(Request $r):RedirectResponse{Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('home')->with('success','You have been signed out.');}
}
