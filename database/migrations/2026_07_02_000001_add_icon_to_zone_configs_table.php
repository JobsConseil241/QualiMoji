<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zone_configs', function (Blueprint $table) {
            $table->string('icon', 60)->nullable()->after('label');
        });

        // Backfill des icônes pour les clés standard existantes.
        $map = [
            'security' => 'Shield',
            'baggage' => 'Luggage',
            'welcome' => 'Navigation',
            'cleanliness' => 'Sparkles',
            'vip_lounge' => 'Crown',
            'shops' => 'ShoppingBag',
            'overall' => 'Plane',
        ];
        foreach ($map as $key => $icon) {
            DB::table('zone_configs')->where('key', $key)->update(['icon' => $icon]);
        }
    }

    public function down(): void
    {
        Schema::table('zone_configs', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
