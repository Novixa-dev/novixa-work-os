<?php

namespace App\Modules\CompanyVault\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CompanyAccount;
use App\Modules\CompanyVault\Requests\CompanyAccountRequest;
use App\Modules\CompanyVault\Resources\CompanyAccountResource;
use App\Support\Like;
use App\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CompanyAccount::class);

        $user = $request->user();
        $query = CompanyAccount::query()
            ->visibleTo($user)
            ->with(['owner', 'creator']);

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } elseif (! $request->boolean('include_archived')) {
            $query->where('status', '!=', 'archived');
        }

        if ($request->boolean('expiring_soon')) {
            $query->whereNotNull('expires_at')
                ->where('expires_at', '<=', now()->addDays(30)->toDateString());
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', Like::contains($search))
                    ->orWhere('platform', 'like', Like::contains($search))
                    ->orWhere('handle', 'like', Like::contains($search))
                    ->orWhere('login_identifier', 'like', Like::contains($search))
                    ->orWhere('url', 'like', Like::contains($search))
                    ->orWhere('notes', 'like', Like::contains($search))
                    ->orWhere('plans', 'like', Like::contains($search));
            });
        }

        $accounts = $query
            ->orderByDesc('is_pinned')
            ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expires_at')
            ->orderByDesc('updated_at')
            ->paginate(Pagination::perPage($request, 50));

        $summaryBase = CompanyAccount::query()->visibleTo($user)->where('status', '!=', 'archived');
        $summary = [
            'total' => (clone $summaryBase)->count(),
            'expiring_soon' => (clone $summaryBase)->whereNotNull('expires_at')->whereBetween('expires_at', [now()->toDateString(), now()->addDays(14)->toDateString()])->count(),
            'expired' => (clone $summaryBase)->whereNotNull('expires_at')->where('expires_at', '<', now()->toDateString())->count(),
            'reminders_due' => (clone $summaryBase)->whereNotNull('remind_at')->where('remind_at', '<=', now()->addDays(7)->toDateString())->count(),
        ];

        return response()->json([
            'data' => CompanyAccountResource::collection($accounts->items()),
            'summary' => $summary,
            'meta' => [
                'current_page' => $accounts->currentPage(),
                'last_page' => $accounts->lastPage(),
                'per_page' => $accounts->perPage(),
                'total' => $accounts->total(),
            ],
        ]);
    }

    public function show(CompanyAccount $account): JsonResponse
    {
        $this->authorize('view', $account);

        $account->load(['owner', 'creator']);

        return response()->json([
            'account' => new CompanyAccountResource($account),
        ]);
    }

    public function store(CompanyAccountRequest $request): JsonResponse
    {
        $this->authorize('create', CompanyAccount::class);

        $validated = $request->validated();
        $user = $request->user();

        if (! $user->isAdmin() && ($validated['visibility'] ?? 'admins_only') === 'admins_only') {
            $validated['visibility'] = 'managers';
        }

        $account = CompanyAccount::create($validated + [
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'owner_id' => $validated['owner_id'] ?? $user->id,
        ]);

        AuditLog::log('company_account.created', $account, [
            'title' => $account->title,
            'category' => $account->category,
            'visibility' => $account->visibility,
        ]);

        return response()->json([
            'message' => 'تم حفظ الحساب/المورد بنجاح / Account saved successfully',
            'account' => new CompanyAccountResource($account->load(['owner', 'creator'])),
        ], 201);
    }

    public function update(CompanyAccountRequest $request, CompanyAccount $account): JsonResponse
    {
        $this->authorize('update', $account);

        $validated = $request->validated();
        $user = $request->user();

        if (! $user->isAdmin() && ($validated['visibility'] ?? null) === 'admins_only') {
            unset($validated['visibility']);
        }

        // Absent secret keys keep existing encrypted values; explicit null clears them.
        $account->update($validated + ['updated_by' => $user->id]);

        AuditLog::log('company_account.updated', $account, [
            'title' => $account->title,
            'updated_fields' => array_keys($validated),
        ]);

        return response()->json([
            'message' => 'تم تحديث البيانات بنجاح / Account updated successfully',
            'account' => new CompanyAccountResource($account->load(['owner', 'creator'])),
        ]);
    }

    public function reveal(Request $request, CompanyAccount $account): JsonResponse
    {
        $this->authorize('reveal', $account);

        AuditLog::log('company_account.secret_revealed', $account, [
            'title' => $account->title,
            'category' => $account->category,
        ]);

        return response()->json([
            'password' => $account->password,
            'ssh_key' => $account->ssh_key,
            'recovery_codes' => $account->recovery_codes,
        ])->header('Cache-Control', 'no-store');
    }

    public function togglePin(CompanyAccount $account): JsonResponse
    {
        $this->authorize('update', $account);

        $account->update(['is_pinned' => ! $account->is_pinned]);

        return response()->json([
            'message' => 'تم تحديث التثبيت / Pin status updated',
            'account' => new CompanyAccountResource($account->load(['owner', 'creator'])),
        ]);
    }

    public function destroy(CompanyAccount $account): JsonResponse
    {
        $this->authorize('delete', $account);

        $title = $account->title;
        $category = $account->category;
        $account->delete();

        AuditLog::log('company_account.deleted', null, [
            'title' => $title,
            'category' => $category,
        ]);

        return response()->json([
            'message' => 'تم الحذف بنجاح / Deleted successfully',
        ]);
    }
}
