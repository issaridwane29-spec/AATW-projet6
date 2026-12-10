<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

/*
 * Vérification de l'adresse email.
 * Déroulement : inscription -> email avec lien signé -> clic -> email_verified_at renseigné.
 */
class EmailVerificationController extends Controller
{
    // Page "Vérifiez votre email".
    public function notice(Request $request)
    {
        return ! config('qrstudio.require_email_verification') || $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.verify-email');
    }

    // Lien reçu par email (/email/verify/{id}/{hash}). La signature de l'URL est contrôlée
    // par le middleware 'signed' (voir routes) ; EmailVerificationRequest vérifie que le lien
    // appartient bien à l'utilisateur connecté.
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill(); // enregistre la date dans email_verified_at

        return redirect()->route('dashboard')->with('status', 'Votre adresse email a été vérifiée.');
    }

    // Renvoie un nouvel email de vérification.
    public function resend(Request $request)
    {
        if (! config('qrstudio.require_email_verification') || $request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Un nouveau lien de vérification vient d\'être envoyé.');
    }
}
