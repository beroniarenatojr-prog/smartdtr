<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('staff_users', 'reset_token')) {
            Schema::table('staff_users', function (Blueprint $table) {
                $table->string('reset_token')->nullable();
            });
        }

        if (! Schema::hasColumn('staff_users', 'reset_token_expires_at')) {
            Schema::table('staff_users', function (Blueprint $table) {
                $table->timestamp('reset_token_expires_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('staff_users', 'reset_token_expires_at')) {
            Schema::table('staff_users', function (Blueprint $table) {
                $table->dropColumn('reset_token_expires_at');
            });
        }

        if (Schema::hasColumn('staff_users', 'reset_token')) {
            Schema::table('staff_users', function (Blueprint $table) {
                $table->dropColumn('reset_token');
            });
        }
    }
};
