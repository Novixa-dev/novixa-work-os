<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the Novixa team accounts that are missing and optionally seeds an empty workspace.
 * Existing accounts are never touched: their password, role and status belong to their owner.
 */
class EnsureTeamAndWorkspace extends Command
{
    protected $signature = 'workos:ensure-team
        {--password= : Password for accounts created now (a random one per account when omitted)}
        {--seed-if-empty : Seed baseline Novixa projects/tasks if no projects exist}';

    protected $description = 'Create missing Novixa team accounts and optionally populate an empty workspace.';

    public function handle(): int
    {
        $team = [
            [
                'name' => 'رضوان (Radwan - System Owner)',
                'email' => 'ak01redwan@novixa.dev',
                'role' => 'owner',
                'job_title' => 'System Owner & Principal Architect / مالك المنظومة',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
            [
                'name' => 'أحمد الحضرمي (Ahmed Al-Hadrami)',
                'email' => 'ahmed@novixa.dev',
                'role' => 'owner',
                'job_title' => 'Founder & CEO / المؤسس والمدير التنفيذي',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
            [
                'name' => 'سارة سالم (Sara Salem)',
                'email' => 'sara@novixa.dev',
                'role' => 'admin',
                'job_title' => 'Operations Lead / مديرة العمليات',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
            [
                'name' => 'طارق باوزير (Tariq Ba-Wazir)',
                'email' => 'tariq@novixa.dev',
                'role' => 'manager',
                'job_title' => 'Technical Lead / قائد تقني ومشاريع',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
            [
                'name' => 'عمر بن محفوظ (Omar Bin-Mahfouz)',
                'email' => 'omar@novixa.dev',
                'role' => 'member',
                'job_title' => 'Senior Fullstack Engineer / مهندس برمجيات أول',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
            [
                'name' => 'فاطمة العطاس (Fatima Al-Attas)',
                'email' => 'fatima@novixa.dev',
                'role' => 'member',
                'job_title' => 'UI/UX & Product Designer / مصممة واجهات',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
            [
                'name' => 'سعيد الكندي (Saeed Al-Kindi)',
                'email' => 'saeed@darhadramout.com',
                'role' => 'guest',
                'job_title' => 'Representative / ممثل دار حضرموت العقارية',
                'locale' => 'ar',
                'timezone' => 'Asia/Riyadh',
                'theme' => 'dark',
            ],
        ];

        foreach ($team as $member) {
            $email = strtolower($member['email']);
            if (User::where('email', $email)->exists()) {
                $this->line("• {$email} already exists, left unchanged.");

                continue;
            }

            User::create([
                ...$member,
                'email' => $email,
                'password' => Hash::make((string) ($this->option('password') ?: Str::password(32))),
                'is_active' => true,
            ]);
            $this->info("✔ User {$email} created (role: {$member['role']}).");
        }

        if ($this->option('seed-if-empty') && app()->isProduction()) {
            $this->error('The baseline seed contains published development passwords and cannot run in production.');

            return self::FAILURE;
        }

        if ($this->option('seed-if-empty') && Project::count() === 0) {
            $this->info('Workspace is empty (0 projects). Seeding baseline products, projects, tasks, and notes...');
            $seeder = new DatabaseSeeder;
            $seeder->run();
            $this->info('✔ Workspace seeded successfully.');
        }

        return self::SUCCESS;
    }
}
