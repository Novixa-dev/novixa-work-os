<?php

namespace App\Modules\Finance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectFinance;
use App\Models\ProjectTransaction;
use App\Modules\Finance\Services\ProjectShares;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owners and admins manage a project's money. Team members see their own share and nothing else. */
class ProjectFinanceController extends Controller
{
    public function __construct(private readonly ProjectShares $shares) {}

    public function show(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        $user = $request->user();
        abort_if($user->isGuest(), 403);

        $summary = $this->shares->for($project);
        $mine = collect($summary['members'])->firstWhere('user.id', $user->id);

        if (! $user->can('manageFinance', $project)) {
            return response()->json([
                'can_manage' => false,
                'currency' => $summary['currency'],
                'mine' => $mine,
                'payouts' => $project->transactions()->where('kind', 'payout')->where('user_id', $user->id)->whereNotNull('paid_on')
                    ->get()->map(fn (ProjectTransaction $t) => $this->present($t)),
            ]);
        }

        return response()->json([
            'can_manage' => true,
            'currency' => $summary['currency'],
            'mine' => $mine,
            'summary' => $summary,
            'settings' => $this->settings($project->finance ?? new ProjectFinance),
            'transactions' => $project->transactions()->with('user')->get()->map(fn (ProjectTransaction $t) => $this->present($t)),
        ]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $this->authorize('manageFinance', $project);

        $validated = $request->validate([
            'currency' => ['required', Rule::in(ProjectFinance::CURRENCIES)],
            'contract_minor' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'company_share_mode' => ['required', Rule::in(['equal_member', 'percent'])],
            'company_share_percent' => ['nullable', 'required_if:company_share_mode,percent', 'numeric', 'min:0', 'max:100'],
            'team_split' => ['required', Rule::in(['effort', 'equal'])],
        ]);
        $finance = $project->finance()->updateOrCreate([], $validated);

        // Amounts stay out of the audit log: the activity feed is visible to the whole team.
        AuditLog::log('project.finance_updated', $project, ['updated_fields' => array_keys($validated)]);

        return response()->json(['message' => 'تم حفظ الاتفاق المالي / Financial terms saved', 'settings' => $this->settings($finance)]);
    }

    public function storeTransaction(Request $request, Project $project): JsonResponse
    {
        $this->authorize('manageFinance', $project);

        $transaction = $project->transactions()->create($this->validated($request) + ['created_by' => $request->user()->id]);
        AuditLog::log('project.transaction_added', $project, ['transaction_id' => $transaction->id, 'kind' => $transaction->kind]);
        $this->announcePayout($transaction, wasPaid: false);

        return response()->json(['message' => 'تم تسجيل الحركة / Transaction saved', 'transaction' => $this->present($transaction)], 201);
    }

    public function updateTransaction(Request $request, Project $project, ProjectTransaction $transaction): JsonResponse
    {
        abort_unless($transaction->project_id === $project->id, 404);
        $this->authorize('manageFinance', $project);

        $wasPaid = $transaction->paid_on !== null;
        $transaction->update($this->validated($request));
        AuditLog::log('project.transaction_updated', $project, ['transaction_id' => $transaction->id, 'kind' => $transaction->kind]);
        $this->announcePayout($transaction, $wasPaid);

        return response()->json(['message' => 'تم تحديث الحركة / Transaction updated', 'transaction' => $this->present($transaction)]);
    }

    public function destroyTransaction(Project $project, ProjectTransaction $transaction): JsonResponse
    {
        abort_unless($transaction->project_id === $project->id, 404);
        $this->authorize('manageFinance', $project);

        $transaction->delete();
        AuditLog::log('project.transaction_deleted', $project, ['transaction_id' => $transaction->id, 'kind' => $transaction->kind]);

        return response()->json(['message' => 'تم حذف الحركة / Transaction deleted']);
    }

    /** Every project's money at a glance, with totals per currency (currencies are never added together). */
    public function overview(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $projects = Project::query()->with(['finance', 'client'])
            ->where(fn ($q) => $q->whereHas('finance')->orWhereHas('transactions'))
            ->orderByDesc('is_focused')->orderBy('sort_order')->orderBy('id')->get();
        $rows = $projects->map(fn (Project $p) => [
            'project' => ['id' => $p->id, 'code' => $p->code, 'name_ar' => $p->name_ar, 'name_en' => $p->name_en, 'status' => $p->status],
            'client' => $p->client ? ['name_ar' => $p->client->name_ar, 'name_en' => $p->client->name_en] : null,
        ] + $this->shares->for($p));

        $totals = $rows->groupBy('currency')->map(fn ($group, $currency) => [
            'currency' => $currency,
            'contract_minor' => $group->sum('contract_minor'),
            'received_minor' => $group->sum('received_minor'),
            'outstanding_minor' => $group->sum('outstanding_minor'),
            'overdue_minor' => $group->sum('overdue_minor'),
            'expenses_minor' => $group->sum('expenses_minor'),
            'company_minor' => $group->sum('company_minor'),
            'team_balance_minor' => $group->sum(fn (array $row) => collect($row['members'])->sum('balance_minor')),
        ])->values();

        $upcoming = ProjectTransaction::query()->with(['project.finance'])->where('kind', 'client_payment')->whereNull('paid_on')
            ->whereNotNull('due_date')->orderBy('due_date')->limit(20)->get()
            ->map(fn (ProjectTransaction $t) => $this->present($t) + [
                'currency' => $t->project->finance->currency ?? 'USD',
                'project' => ['id' => $t->project->id, 'code' => $t->project->code, 'name_ar' => $t->project->name_ar, 'name_en' => $t->project->name_en],
            ]);

        return response()->json(['totals' => $totals, 'projects' => $rows, 'upcoming' => $upcoming]);
    }

    private function announcePayout(ProjectTransaction $t, bool $wasPaid): void
    {
        if ($t->kind === 'payout' && $t->paid_on !== null && ! $wasPaid) {
            Notify::send(
                [$t->user], 'finance.payout',
                "تم تسجيل دفعة لك في مشروع {$t->project->name_ar}", "A payment to you was recorded in {$t->project->code}",
                "/projects/{$t->project_id}?tab=finance", "payout:{$t->id}"
            );
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'kind' => ['required', Rule::in(ProjectTransaction::KINDS)],
            'title' => ['required', 'string', 'max:255'],
            'amount_minor' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'due_date' => ['nullable', 'date'],
            'paid_on' => ['nullable', 'date'],
            'user_id' => ['nullable', 'required_if:kind,payout', 'integer', Rule::exists('users', 'id')->whereNot('role', 'guest')],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($validated['kind'] !== 'payout') {
            $validated['user_id'] = null;
        }

        return $validated;
    }

    /** @return array<string, mixed> */
    private function settings(ProjectFinance $finance): array
    {
        return [
            'currency' => $finance->currency,
            'contract_minor' => $finance->contract_minor,
            'company_share_mode' => $finance->company_share_mode,
            'company_share_percent' => $finance->company_share_percent === null ? null : (float) $finance->company_share_percent,
            'team_split' => $finance->team_split,
        ];
    }

    /** @return array<string, mixed> */
    private function present(ProjectTransaction $t): array
    {
        return [
            'id' => $t->id,
            'kind' => $t->kind,
            'title' => $t->title,
            'amount_minor' => $t->amount_minor,
            'due_date' => $t->due_date?->format('Y-m-d'),
            'paid_on' => $t->paid_on?->format('Y-m-d'),
            'is_overdue' => $t->paid_on === null && $t->due_date !== null && $t->due_date->lt(now()->startOfDay()),
            'user' => $t->user ? ['id' => $t->user->id, 'name' => $t->user->name] : null,
            'reference' => $t->reference,
            'note' => $t->note,
        ];
    }
}
