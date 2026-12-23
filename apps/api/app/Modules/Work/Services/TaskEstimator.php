<?php

namespace App\Modules\Work\Services;

use App\Models\ProjectSprint;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkRules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Suggests a task's type, weight, hours, deadline and assignee.
 *
 * It runs on this server only: no paid service and no task text leaves the workspace. Words in the title give
 * a first size, then finished tasks that look alike correct it, so it gets closer to the team as work is done.
 */
class TaskEstimator
{
    private const TYPE_WORDS = [
        'bug' => ['bug', 'fix', 'error', 'crash', 'broken', 'اصلاح', 'خطا', 'خلل', 'عطل', 'مشكله', 'ملاحظات'],
        'test' => ['test', 'tests', 'testing', 'qa', 'review', 'audit', 'اختبار', 'اختبارات', 'فحص', 'مراجعه', 'تدقيق'],
        'design' => ['design', 'ui', 'ux', 'figma', 'logo', 'wireframe', 'تصميم', 'هويه', 'شعار', 'مخططات'],
        'docs' => ['docs', 'documentation', 'guide', 'content', 'readme', 'توثيق', 'دليل', 'محتوى', 'محتوي', 'تدريب', 'كتابه'],
        'infra' => ['deploy', 'deployment', 'server', 'docker', 'ci', 'backup', 'domain', 'hosting', 'environment', 'نشر', 'خادم', 'استضافه', 'نسخ', 'بيئه', 'دومين', 'اطلاق'],
        'planning' => ['plan', 'meeting', 'research', 'requirements', 'scope', 'analysis', 'خطه', 'تخطيط', 'اجتماع', 'تحليل', 'متطلبات', 'دراسه', 'بحث', 'نطاق'],
    ];

    private const BASE_POINTS = ['bug' => 2, 'test' => 3, 'design' => 5, 'docs' => 2, 'infra' => 3, 'planning' => 2, 'feature' => 5];

    private const BIG = [
        'system', 'module', 'platform', 'engine', 'integration', 'migration', 'payment', 'payments', 'auth', 'permissions', 'offline', 'realtime', 'search', 'architecture', 'dashboard', 'reports', 'sync', 'import',
        'نظام', 'وحده', 'منصه', 'محرك', 'تكامل', 'ربط', 'ترحيل', 'دفع', 'مدفوعات', 'صلاحيات', 'بحث', 'معماريه', 'لوحه', 'تقارير', 'مزامنه', 'استيراد', 'فوتره', 'محاسبه', 'مخزون',
    ];

    private const SMALL = [
        'text', 'color', 'colour', 'icon', 'label', 'typo', 'rename', 'link', 'button', 'copy', 'minor', 'small', 'update',
        'نص', 'لون', 'ايقونه', 'تسميه', 'رابط', 'زر', 'بسيط', 'صغير', 'تعديل', 'تحديث',
    ];

    /** @var Collection<int, array{tokens: list<string>, points: int, code: string}>|null */
    private ?Collection $history = null;

    /**
     * @return array{type: string, points: int, hours: float, reasons: list<array{key: string, params: array<string, string|int>}>}
     */
    public function estimate(string $title, ?string $description = null): array
    {
        $titleTokens = $this->tokens($title);
        $type = $this->type($titleTokens);
        $reasons = [['key' => 'type', 'params' => ['type' => $type]]];

        $size = (int) array_search(self::BASE_POINTS[$type], Task::POINTS, true);
        if ($big = $this->firstMatch($titleTokens, self::BIG)) {
            $size++;
            $reasons[] = ['key' => 'big', 'params' => ['word' => $big]];
        }
        if ($small = $this->firstMatch($titleTokens, self::SMALL)) {
            $size--;
            $reasons[] = ['key' => 'small', 'params' => ['word' => $small]];
        }
        // A long description usually lists several requirements.
        if (mb_strlen((string) $description) > 600) {
            $size++;
            $reasons[] = ['key' => 'long', 'params' => []];
        }
        $points = Task::POINTS[max(0, min($size, count(Task::POINTS) - 1))];

        $similar = $this->similar($titleTokens);
        if ($similar->isNotEmpty()) {
            $points = $this->nearestPoints(($points + 2 * $similar->avg('points')) / 3);
            $reasons[] = ['key' => 'similar', 'params' => ['count' => $similar->count(), 'codes' => $similar->pluck('code')->implode(', ')]];
        }

        return ['type' => $type, 'points' => $points, 'hours' => $this->hoursFor($points), 'reasons' => $reasons];
    }

    public function hoursFor(int $points): float
    {
        return round($points * WorkRules::all()['hours_per_point'], 2);
    }

    /** Fills only what a person left empty. */
    public function fill(Task $task): void
    {
        if ($task->points !== null && $task->type !== null && $task->estimated_hours !== null) {
            return;
        }

        $estimate = $this->estimate(trim("{$task->title_ar} {$task->title_en}"), $task->description_ar ?? $task->description_en);
        $task->type ??= $estimate['type'];
        if ($task->points === null) {
            // Hours typed by a person say more about the size than the title does.
            $task->points = $task->estimated_hours > 0
                ? $this->nearestPoints((float) $task->estimated_hours / WorkRules::all()['hours_per_point'])
                : $estimate['points'];
            $task->estimate_source = 'auto';
        }
        $task->estimated_hours ??= $this->hoursFor($task->points);
    }

    /**
     * The working day on which the person would finish, after the work already on their list.
     */
    public function dueDate(float $hours, ?int $assigneeId, ?ProjectSprint $sprint): string
    {
        $rules = WorkRules::all();
        $queued = $assigneeId === null ? 0.0 : (float) Task::query()
            ->where('assignee_id', $assigneeId)->whereIn('status', ['todo', 'in_progress'])->sum('estimated_hours');

        $start = $sprint?->start_date?->isFuture() ? $sprint->start_date->copy() : now()->startOfDay();
        $due = $this->addWorkingDays($start, (int) ceil(($queued + $hours) / $rules['daily_hours']));

        // Work planned into a sprint is due inside it.
        if ($sprint?->end_date && ! $sprint->end_date->isPast() && $due->gt($sprint->end_date)) {
            $due = $sprint->end_date;
        }

        return $due->format('Y-m-d');
    }

    /**
     * The team member with the least open work.
     *
     * @param  Collection<int, User>  $members
     */
    public function leastBusy(Collection $members): ?User
    {
        $load = Task::query()->whereIn('assignee_id', $members->pluck('id'))
            ->whereNotIn('status', ['done', 'cancelled'])->whereNull('parent_id')
            ->groupBy('assignee_id')->selectRaw('assignee_id, SUM(COALESCE(points, 1)) as load_points')->pluck('load_points', 'assignee_id');

        return $members->sortBy(fn (User $u) => (int) ($load[$u->id] ?? 0))->first();
    }

    private function addWorkingDays(Carbon $date, int $days): Carbon
    {
        $date = $date->copy();
        while ($days > 0) {
            $date->addDay();
            // The team's weekend is Friday and Saturday.
            if (! $date->isFriday() && ! $date->isSaturday()) {
                $days--;
            }
        }

        return $date;
    }

    /** @param  list<string>  $tokens */
    private function type(array $tokens): string
    {
        foreach (self::TYPE_WORDS as $type => $words) {
            if ($this->firstMatch($tokens, $words) !== null) {
                return $type;
            }
        }

        return 'feature';
    }

    /**
     * @param  list<string>  $tokens
     * @param  list<string>  $words
     */
    private function firstMatch(array $tokens, array $words): ?string
    {
        return array_values(array_intersect($tokens, $words))[0] ?? null;
    }

    /**
     * Finished tasks sharing at least half of their words with this one, closest first.
     *
     * @param  list<string>  $tokens
     * @return Collection<int, covariant array{tokens: list<string>, points: int, code: string, score: float|int}>
     */
    private function similar(array $tokens): Collection
    {
        $this->history ??= Task::query()
            ->where('status', 'done')->whereNull('parent_id')
            // Only sizes a person confirmed or time that was measured; learning from our own guesses proves nothing.
            ->where(fn ($q) => $q->where('estimate_source', 'manual')->orWhere('actual_hours', '>', 0))
            ->latest('completed_at')->limit(500)->get(['code', 'title_ar', 'title_en', 'points', 'actual_hours'])
            ->map(fn (Task $t) => [
                'tokens' => $this->tokens("{$t->title_ar} {$t->title_en}"),
                'points' => $t->actual_hours > 0 ? $this->nearestPoints((float) $t->actual_hours / WorkRules::all()['hours_per_point']) : (int) $t->points,
                'code' => $t->code,
            ])->toBase();

        return $this->history
            ->map(fn (array $row) => [...$row, 'score' => count(array_intersect($tokens, $row['tokens'])) / max(1, min(count($tokens), count($row['tokens'])))])
            ->filter(fn (array $row) => $row['points'] > 0 && $row['score'] >= 0.5 && count(array_intersect($tokens, $row['tokens'])) >= 2)
            ->sortByDesc('score')->take(3)->values();
    }

    private function nearestPoints(float $value): int
    {
        return (new Collection(Task::POINTS))->sortBy(fn (int $p) => abs($p - $value))->first();
    }

    /**
     * Lower-case words with Arabic spelling variants folded, without the article and without very short words.
     *
     * @return list<string>
     */
    private function tokens(string $text): array
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_map(fn (string $w) => (string) preg_replace('/^(?:وال|بال|لل|ال)(?=\p{L}{3})/u', '', $w), $words);

        return array_values(array_unique(array_filter($words, fn (string $w) => mb_strlen($w) >= 2)));
    }
}
