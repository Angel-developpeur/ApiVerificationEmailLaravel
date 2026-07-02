<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('email:clean-verifications')]
#[Description('Elimina códigos de verificación validados o creados hace más de 30 minutos.')]
class CleanEmailVerifications extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $deleted = \App\Models\EmailVerification::where('is_verified', true)
            ->orWhere('created_at', '<=', \Illuminate\Support\Carbon::now()->subMinutes(30))
            ->delete();

        $this->info("Limpieza completada: se eliminaron {$deleted} registros.");
    }
}
