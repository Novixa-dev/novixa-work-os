<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            if (! Schema::hasColumn('password_reset_tokens', 'purpose')) {
                $table->string('purpose', 20)->default('reset')->after('token');
            }
            if (! Schema::hasColumn('password_reset_tokens', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('created_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $cols = array_filter(['purpose', 'expires_at'], fn ($c) => Schema::hasColumn('password_reset_tokens', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
