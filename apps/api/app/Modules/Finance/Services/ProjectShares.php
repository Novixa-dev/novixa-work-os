<?php

namespace App\Modules\Finance\Services;

use App\Models\Project;
use App\Models\ProjectFinance;
use App\Models\ProjectTransaction;
use App\Modules\Work\Services\EffortReport;
use Illuminate\Support\Collection;

/**
 * Splits a project's income between the company and the team.
 *
 * Expenses come off first. The company then takes its share, by default the same as one person would get if
 * everybody had worked equally: with 4 people that is 1/5. The rest is split by finished effort (or equally).
 */
class ProjectShares
{
    public function __construct(private readonly EffortReport $effort) {}

    /** @return array<string, mixed> */
    public function for(Project $project): array
    {
        $finance = $project->finance ?? new ProjectFinance;
        $transactions = $project->transactions()->with('user')->get();
        $paid = fn (string $kind): int => (int) $transactions->where('kind', $kind)->whereNotNull('paid_on')->sum('amount_minor');
        $all = fn (string $kind): int => (int) $transactions->where('kind', $kind)->sum('amount_minor');

        $received = $paid('client_payment');
        // The agreed price, or what was scheduled and received when no price was entered.
        $contract = max($finance->contract_minor, $all('client_payment'));
        $netReceived = max(0, $received - $paid('expense'));
        $netExpected = max(0, $contract - $all('expense'));

        $rows = $this->effort->rows($project);
        $companyPercent = $this->companyPercent($finance, $rows->count());
        $weights = $finance->team_split === 'equal'
            ? $rows->map(fn () => 1)->all()
            : $rows->map(fn (array $row) => $row['done_points'])->all();

        [$companyNow, $teamNow] = $this->divide($netReceived, $companyPercent, $weights);
        [$companyExpected, $teamExpected] = $this->divide($netExpected, $companyPercent, $weights);
        $payouts = $transactions->where('kind', 'payout')->whereNotNull('paid_on')->groupBy('user_id')->map(fn (Collection $t) => (int) $t->sum('amount_minor'));

        $members = $rows->map(fn (array $row, int $i) => [
            'user' => $row['user'],
            'done_points' => $row['done_points'],
            'effort_percent' => $row['effort_percent'],
            'earned_minor' => $teamNow[$i],
            'expected_minor' => $teamExpected[$i],
            'paid_minor' => $payouts[$row['user']['id']] ?? 0,
            'balance_minor' => $teamNow[$i] - ($payouts[$row['user']['id']] ?? 0),
        ])->values();

        return [
            'currency' => $finance->currency,
            'contract_minor' => $contract,
            'received_minor' => $received,
            'outstanding_minor' => max(0, $contract - $received),
            'overdue_minor' => (int) $transactions->where('kind', 'client_payment')
                ->filter(fn (ProjectTransaction $t) => $t->paid_on === null && $t->due_date?->lt(now()->startOfDay()))->sum('amount_minor'),
            'expenses_minor' => $paid('expense'),
            'payouts_minor' => $paid('payout'),
            'company_percent' => $companyPercent,
            'company_minor' => $companyNow,
            'company_expected_minor' => $companyExpected,
            // Income that nobody has earned yet because no weighted task is finished.
            'unassigned_minor' => $netReceived - $companyNow - array_sum($teamNow),
            'members' => $members,
        ];
    }

    private function companyPercent(ProjectFinance $finance, int $people): float
    {
        return $finance->company_share_mode === 'percent'
            ? (float) $finance->company_share_percent
            : round(100 / ($people + 1), 2);
    }

    /**
     * @param  array<int, int>  $weights
     * @return array{0: int, 1: array<int, int>} the company's part and each person's part, never more than $amount in total
     */
    private function divide(int $amount, float $companyPercent, array $weights): array
    {
        $company = (int) round($amount * $companyPercent / 100);
        $pool = $amount - $company;
        $total = array_sum($weights);
        if ($total === 0) {
            return [$company, array_map(fn () => 0, $weights)];
        }

        $parts = array_map(fn (int $w) => intdiv($pool * $w, $total), $weights);
        // Hand out the cents lost to rounding, largest remainder first, so the parts add up exactly.
        $remainders = array_map(fn (int $w) => ($pool * $w) % $total, $weights);
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, $pool - array_sum($parts)) as $i) {
            $parts[$i]++;
        }

        return [$company, $parts];
    }
}
