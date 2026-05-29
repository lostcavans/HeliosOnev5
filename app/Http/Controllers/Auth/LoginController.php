<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller; use App\Models\HeliosUser; use App\Services\AuditService; use Illuminate\Http\Request; use Illuminate\Support\Facades\Hash;
class LoginController extends Controller
{
    public function showLoginForm(){ return view('auth.login'); }
    public function login(Request $request, AuditService $audit)
    {
        $data=$request->validate(['email'=>'required|email','password'=>'required|string']);
        $user=HeliosUser::where('email_user',$data['email'])->where('status_user',1)->first();
        if (!$user || !Hash::check($data['password'], $user->pass_user)) return back()->withErrors(['email'=>'Credenciales inválidas.'])->onlyInput('email');
        auth()->login($user); $request->session()->regenerate(); session(['last_activity_at'=>time()]);
        $audit->log('login','user',$user->id_user,'Inicio de sesión correcto');
        return redirect()->route('dashboard');
    }
    public function logout(Request $request, AuditService $audit)
    {
        if (auth()->check()) $audit->log('logout','user',auth()->id(),'Cierre de sesión');
        auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
