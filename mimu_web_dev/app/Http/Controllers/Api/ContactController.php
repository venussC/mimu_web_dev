<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class ContactController extends Controller
{
    public function send(
        Request $request,
        AccountAccessService $access
    ) {
        $user = $request->user();

        abort_unless(
            $user && $access->canAccessAndroid($user),
            403,
            'Cuenta no autorizada.'
        );

        $validated = $request->validate([
            'subject' => [
                'required',
                'string',
                'max:150'
            ],
            'message' => [
                'required',
                'string',
                'min:10',
                'max:3000'
            ],
        ]);

        $key = 'mimu-contact:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'success' => false,
                'message' => 'Espera un minuto antes de enviar otra consulta.',
            ], 429);
        }

        RateLimiter::hit($key, 60);

        $name = trim(
            $user->name . ' ' . $user->last_name
        );

        $email = $user->email;

        $subject = trim($validated['subject']);

        $message = trim($validated['message']);

        $body = "NUEVA CONSULTA DE SOPORTE MIMU\n\n"
            . "Nombre: {$name}\n"
            . "Correo: {$email}\n"
            . "Asunto: {$subject}\n\n"
            . "Mensaje:\n{$message}\n\n"
            . "Consulta enviada desde la aplicación MIMU.\n"
            . "Puedes responder directamente al tutor.";

        try {
            Mail::raw(
                $body,
                function ($mail) use ($email, $name) {

                    $mail->to('mimueducacion@gmail.com')
                        ->replyTo($email, $name)
                        ->subject('MIMU | Nueva consulta de soporte');
                }
            );

        } catch (\Throwable $exception) {

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar el mensaje. Intenta nuevamente.',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tu mensaje ha sido enviado correctamente.',
        ]);
    }
}