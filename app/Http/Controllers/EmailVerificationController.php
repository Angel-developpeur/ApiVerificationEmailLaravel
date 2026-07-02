<?php

namespace App\Http\Controllers;

use App\Mail\SendVerificationCode;
use App\Models\EmailVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class EmailVerificationController extends Controller
{
    /**
     * Request a verification code for the given email.
     */
    public function requestVerificationCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $email = $validated['email'];
        // Generate a 6-digit numeric verification code
        $code = (string) random_int(100000, 999999);

        try {
            // Store the verification attempt in the database
            EmailVerification::create([
                'email' => $email,
                'code' => $code,
                'is_verified' => false,
            ]);

            // Send the email with the custom template
            Mail::to($email)->send(new SendVerificationCode($code));

            return response()->json([
                'success' => true,
                'message' => 'Código de verificación enviado con éxito al correo proporcionado.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al enviar el código de verificación.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate the verification code for the given email.
     */
    public function verifyCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'code' => 'required|string|size:6',
        ]);

        $email = $validated['email'];
        $code = $validated['code'];

        // Find a record matching the email and code that is not verified and was created within the last 30 minutes
        $verification = EmailVerification::where('email', $email)
            ->where('code', $code)
            ->where('is_verified', false)
            ->where('created_at', '>=', Carbon::now()->subMinutes(30))
            ->first();

        if (!$verification) {
            return response()->json([
                'success' => false,
                'message' => 'El código de verificación es inválido o ha expirado.',
            ], 400);
        }

        // Mark as verified
        $verification->update([
            'is_verified' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'El correo electrónico ha sido verificado con éxito.',
        ]);
    }
}
