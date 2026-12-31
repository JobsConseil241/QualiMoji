<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** La modification d'un utilisateur journalisait son mot de passe en clair. */
return new class extends Migration
{
    public function up(): void
    {
        $secrets = ['password', 'current_password', 'token'];

        // Pagination par identifiant : une ligne corrigée sort du filtre, un décalage en sauterait d'autres.
        DB::table('audit_logs')
            ->where(function ($query) use ($secrets) {
                foreach ($secrets as $key) {
                    $query->orWhere('details', 'like', "%{$key}%");
                }
            })
            ->eachById(function ($log) use ($secrets) {
                $details = json_decode($log->details, true);
                // Certaines lignes ont été encodées deux fois.
                $details = is_string($details) ? json_decode($details, true) : $details;
                if (is_array($details) && array_intersect($secrets, array_keys($details))) {
                    DB::table('audit_logs')->where('id', $log->id)
                        ->update(['details' => json_encode(array_diff_key($details, array_flip($secrets)))]);
                }
            }, 500);
    }

    public function down(): void
    {
        // Irréversible, volontairement.
    }
};
