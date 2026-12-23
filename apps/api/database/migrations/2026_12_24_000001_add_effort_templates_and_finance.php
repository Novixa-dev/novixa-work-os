<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->after('priority'); // Task::TYPES
            $table->unsignedSmallInteger('points')->nullable()->after('type'); // weight of the work, Task::POINTS
            $table->string('estimate_source', 10)->nullable()->after('estimated_hours'); // auto, manual
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('is_focused')->default(false)->after('priority');
            $table->unsignedInteger('sort_order')->default(0)->after('is_focused');
        });

        Schema::create('task_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('minutes');
            $table->date('spent_on');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('task_id');
            $table->index(['user_id', 'spent_on']);
        });

        Schema::create('project_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->json('phases'); // [{title_ar, title_en, tasks: [{title_ar, title_en, type, priority, points}]}]
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Money is stored in minor units (cents) and never as a float.
        Schema::create('project_finances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained('projects')->cascadeOnDelete();
            $table->char('currency', 3)->default('USD');
            $table->unsignedBigInteger('contract_minor')->default(0);
            $table->string('company_share_mode', 20)->default('equal_member'); // equal_member, percent
            $table->decimal('company_share_percent', 5, 2)->nullable();
            $table->string('team_split', 10)->default('effort'); // effort, equal
            $table->timestamps();
        });

        Schema::create('project_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('kind', 20); // client_payment, expense, payout
            $table->string('title');
            $table->unsignedBigInteger('amount_minor');
            $table->date('due_date')->nullable();
            $table->date('paid_on')->nullable(); // null while it is only planned
            // Payouts name who was paid; accounts with payouts are kept.
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'kind']);
            $table->index('due_date');
            $table->index('user_id');
        });

        $templates = json_decode((string) file_get_contents(database_path('data/project-templates.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($templates as $template) {
            DB::table('project_templates')->insert([
                'name_ar' => $template['name_ar'],
                'name_en' => $template['name_en'],
                'description_ar' => $template['description_ar'],
                'phases' => json_encode($template['phases'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Hours typed before time entries existed stay counted, credited to the assignee.
        DB::table('tasks')->where('actual_hours', '>', 0)->whereNotNull('assignee_id')->orderBy('id')->each(function (object $task) {
            DB::table('task_time_entries')->insert([
                'task_id' => $task->id,
                'user_id' => $task->assignee_id,
                'minutes' => (int) round($task->actual_hours * 60),
                'spent_on' => substr((string) ($task->completed_at ?? $task->updated_at ?? now()), 0, 10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_transactions');
        Schema::dropIfExists('project_finances');
        Schema::dropIfExists('project_templates');
        Schema::dropIfExists('task_time_entries');
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn(['is_focused', 'sort_order']));
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn(['type', 'points', 'estimate_source']));
    }
};
