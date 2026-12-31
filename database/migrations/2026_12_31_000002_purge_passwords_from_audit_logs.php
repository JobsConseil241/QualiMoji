<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** La modification d'un utilisateur journalisait son mot de passe en clair. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('audit_logs')->where('details', 'like', '%password%')->orderBy('id')->each(function ($log) {
            $details = json_decode($log->details, true);
            // Certaines lignes ont été encodées deux fois.
            $details = is_string($details) ? json_decode($details, true) : $details;
            if (is_array($details) && array_key_exists('password', $details)) {
                unset($details['password']);
                DB::table('audit_logs')->where('id', $log->id)->update(['details' => json_encode($details)]);
            }
        });
    }

    public function down(): void
    {
        // Irréversible, volontairement.
    }
};
