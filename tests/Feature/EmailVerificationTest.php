<?php

namespace Tests\Feature;

use App\Mail\SendVerificationCode;
use App\Models\EmailVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test requesting a verification code successfully sends mail and saves record.
     */
    public function test_can_request_verification_code(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/verification/request', [
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Código de verificación enviado con éxito al correo proporcionado.',
            ]);

        // Assert record created in database
        $this->assertDatabaseHas('email_verifications', [
            'email' => 'test@example.com',
            'is_verified' => false,
        ]);

        // Retrieve code from database
        $verification = EmailVerification::first();
        $this->assertNotNull($verification->code);
        $this->assertEquals(6, strlen($verification->code));

        // Assert email was sent
        Mail::assertSent(SendVerificationCode::class, function ($mail) use ($verification) {
            return $mail->hasTo('test@example.com') && $mail->code === $verification->code;
        });
    }

    /**
     * Test requesting a verification code with invalid email.
     */
    public function test_cannot_request_verification_code_with_invalid_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/verification/request', [
            'email' => 'invalid-email',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('email_verifications', 0);
        Mail::assertNothingSent();
    }

    /**
     * Test verifying a code successfully.
     */
    public function test_can_verify_email_with_valid_code(): void
    {
        $verification = EmailVerification::create([
            'email' => 'test@example.com',
            'code' => '123456',
            'is_verified' => false,
        ]);

        $response = $this->postJson('/api/verification/verify', [
            'email' => 'test@example.com',
            'code' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'El correo electrónico ha sido verificado con éxito.',
            ]);

        // Assert database updated
        $this->assertTrue($verification->fresh()->is_verified);
    }

    /**
     * Test verifying with invalid code.
     */
    public function test_cannot_verify_email_with_invalid_code(): void
    {
        $verification = EmailVerification::create([
            'email' => 'test@example.com',
            'code' => '123456',
            'is_verified' => false,
        ]);

        $response = $this->postJson('/api/verification/verify', [
            'email' => 'test@example.com',
            'code' => '654321', // Wrong code
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'El código de verificación es inválido o ha expirado.',
            ]);

        // Assert database remains unverified
        $this->assertFalse($verification->fresh()->is_verified);
    }

    /**
     * Test verifying an expired code (older than 30 mins).
     */
    public function test_cannot_verify_expired_code(): void
    {
        Carbon::setTestNow(Carbon::now()->subMinutes(31));

        $verification = EmailVerification::create([
            'email' => 'test@example.com',
            'code' => '123456',
            'is_verified' => false,
        ]);

        Carbon::setTestNow(); // Reset time to present

        $response = $this->postJson('/api/verification/verify', [
            'email' => 'test@example.com',
            'code' => '123456',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'El código de verificación es inválido o ha expirado.',
            ]);

        $this->assertFalse($verification->fresh()->is_verified);
    }

    /**
     * Test the clean-up command/scheduler.
     */
    public function test_cleanup_cronjob_deletes_verified_and_old_records(): void
    {
        // 1. Verified (should be deleted)
        $verified = EmailVerification::create([
            'email' => 'verified@example.com',
            'code' => '111111',
            'is_verified' => true,
        ]);

        // 2. Not verified and created 31 minutes ago (should be deleted)
        Carbon::setTestNow(Carbon::now()->subMinutes(31));
        $expired = EmailVerification::create([
            'email' => 'expired@example.com',
            'code' => '222222',
            'is_verified' => false,
        ]);
        Carbon::setTestNow(); // Reset time to present

        // 3. Not verified, created 5 mins ago (should remain)
        $active = EmailVerification::create([
            'email' => 'active@example.com',
            'code' => '333333',
            'is_verified' => false,
        ]);

        // Run cleanup artisan command
        $this->artisan('email:clean-verifications')
            ->expectsOutput('Limpieza completada: se eliminaron 2 registros.')
            ->assertExitCode(0);

        // Assert database state
        $this->assertDatabaseMissing('email_verifications', ['id' => $verified->id]);
        $this->assertDatabaseMissing('email_verifications', ['id' => $expired->id]);
        $this->assertDatabaseHas('email_verifications', ['id' => $active->id]);
    }
}
