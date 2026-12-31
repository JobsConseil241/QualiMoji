<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const OWNED = ['audit_logs', 'whatsapp_logs', 'report_schedules', 'report_histories'];

    private const DEMO = ['branches', 'feedbacks', 'alerts'];

    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
            $table->boolean('is_active')->default(true)->after('slug');
            $table->string('template')->nullable();
            $table->string('branch_label_singular', 40)->default('Agence');
            $table->string('branch_label_plural', 40)->default('Agences');
        });

        $taken = [];
        foreach (DB::table('organizations')->orderBy('created_at')->get(['id', 'name']) as $org) {
            $base = Str::slug($org->name) ?: 'client';
            $slug = $base;
            for ($i = 2; isset($taken[$slug]); $i++) {
                $slug = "$base-$i";
            }
            $taken[$slug] = true;
            DB::table('organizations')->where('id', $org->id)->update(['slug' => $slug]);
        }

        foreach (self::DEMO as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->boolean('is_demo')->default(false)->index());
        }
        foreach (self::OWNED as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->uuid('organization_id')->nullable()->index();
                $table->foreign('organization_id')->references('id')->on('organizations')->nullOnDelete();
            });
        }

        DB::statement('UPDATE audit_logs SET organization_id = (SELECT organization_id FROM users WHERE users.id = audit_logs.actor_id)');
        DB::statement('UPDATE report_schedules SET organization_id = (SELECT organization_id FROM users WHERE users.id = report_schedules.user_id)');
        DB::statement('UPDATE report_histories SET organization_id = (SELECT organization_id FROM users WHERE users.id = report_histories.user_id)');
        DB::statement('UPDATE whatsapp_logs SET organization_id = (SELECT branches.organization_id FROM feedbacks JOIN branches ON branches.id = feedbacks.branch_id WHERE feedbacks.id = whatsapp_logs.feedback_id)');
    }

    public function down(): void
    {
        foreach (self::OWNED as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['organization_id']);
                $table->dropIndex(['organization_id']);
                $table->dropColumn('organization_id');
            });
        }
        foreach (self::DEMO as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['is_demo']);
                $table->dropColumn('is_demo');
            });
        }
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'is_active', 'template', 'branch_label_singular', 'branch_label_plural']);
        });
    }
};
