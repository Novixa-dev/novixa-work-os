<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_sprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('goal_ar')->nullable();
            $table->text('goal_en')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('planned'); // planned, active, completed
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'number']);
            $table->index(['project_id', 'status']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('sprint_id')->nullable()->after('milestone_id')
                ->constrained('project_sprints')->nullOnDelete();
            $table->index('sprint_id');
        });

        // Vault passwords were stored as plain text. Re-runnable: values that already decrypt are left alone.
        DB::table('project_notes')->whereNotNull('password')->orderBy('id')->each(function (object $note) {
            if ($this->decrypt($note->password) === null) {
                DB::table('project_notes')->where('id', $note->id)
                    ->update(['password' => Crypt::encryptString($note->password)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('project_notes')->whereNotNull('password')->orderBy('id')->each(function (object $note) {
            $plain = $this->decrypt($note->password);
            if ($plain !== null) {
                DB::table('project_notes')->where('id', $note->id)->update(['password' => $plain]);
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['sprint_id']);
            $table->dropIndex(['sprint_id']);
            $table->dropColumn('sprint_id');
        });
        Schema::dropIfExists('project_sprints');
    }

    private function decrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
};
