<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/*
 * Gère l'inscription, la connexion et la déconnexion.
 * Les redirections utilisent la route nommée "dashboard" : elle doit exister
 * (c'est le tableau de bord de la tâche 9).
 */
class AuthController extends Controller
{
    public function showRegister() { return view('auth.register'); }
    public function showLogin()    { return view('auth.login'); }

    // Traite le formulaire d'inscription (RegisterRequest a déjà validé les champs).
    public function register(RegisterRequest $request)
    {
        // On remplit les colonnes une à une (le champ du formulaire "password"
        // va dans la colonne "mot_de_passe", hachée automatiquement par le modèle).
        $user = new User();
        $user->nom          = $request->input('nom');
        $user->email        = $request->input('email');
        $user->mot_de_passe = $request->input('password');
        $user->role         = User::ROLE_USER; // tout nouveau compte est un simple utilisateur
        $user->save();

        // L'événement déclenche l'envoi du lien uniquement si la vérification est activée.
        if (config('qrstudio.require_email_verification')) {
            event(new Registered($user));
        }

        Auth::login($user);
        $request->session()->regenerate(); // anti "fixation de session"

        return redirect()->route(config('qrstudio.require_email_verification')
            ? 'verification.notice'
            : 'dashboard');
    }

    // Traite le formulaire de connexion.
    public function login(LoginRequest $request)
    {
        // Auth::attempt cherche l'utilisateur par email, puis compare le mot de passe saisi
        // au hash de la colonne "mot_de_passe" (via getAuthPassword() du modèle).
        // Le 2e paramètre active "Se souvenir de moi" si la case est cochée.
        if (Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            $request->session()->regenerate();

            // intended() renvoie vers la page voulue avant la redirection vers /login ;
            // par défaut, vers le tableau de bord.
            return redirect()->intended(route('dashboard'));
        }

        // Échec : message volontairement vague (on ne dit pas si c'est l'email ou le mot de passe
        // qui est faux). onlyInput garde l'email saisi, jamais le mot de passe.
        return back()
            ->withErrors(['email' => 'Identifiants incorrects.'])
            ->onlyInput('email');
    }

    // Déconnexion (appelée en POST depuis un formulaire avec @csrf).
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
