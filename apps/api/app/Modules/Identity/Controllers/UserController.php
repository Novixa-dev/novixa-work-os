<?php

namespace App\Modules\Identity\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\TeamInvitationMail;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use App\Modules\Identity\Requests\UserCreateRequest;
use App\Modules\Identity\Requests\UserUpdateRequest;
use App\Modules\Identity\Resources\UserResource;
use App\Modules\Identity\Services\PasswordTokenService;
use App\Support\Like;
use App\Support\Notify;
use App\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', Like::contains($search))
                    ->orWhere('email', 'like', Like::contains($search))
                    ->orWhere('job_title', 'like', Like::contains($search));
            });
        }

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->input('active'), FILTER_VALIDATE_BOOLEAN));
        }

        $users = $query->orderBy('name')->paginate(Pagination::perPage($request, 25));

        return response()->json([
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    public function store(UserCreateRequest $request, PasswordTokenService $tokens): JsonResponse
    {
        $validated = $request->validated();
        $rawPassword = ! empty($validated['password']) ? $validated['password'] : Str::random(32);
        $validated['password'] = Hash::make($rawPassword);

        $user = User::create($validated);

        AuditLog::log('user.created', $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ]);

        Notification::create([
            'user_id' => $user->id,
            'type' => 'team_invitation',
            'title_ar' => 'مرحباً بك في Novixa WorkOS',
            'title_en' => 'Welcome to Novixa WorkOS',
            'body_ar' => 'تم إنشاء حسابك بنجاح. يمكنك الآن استعراض المشاريع والمهام.',
            'body_en' => 'Your account has been created. You can now browse projects and tasks.',
            'link' => '/dashboard',
        ]);

        $plainToken = $tokens->issue($user, PasswordTokenService::PURPOSE_SETUP);
        $setupUrl = $tokens->buildUrl($user->email, $plainToken, PasswordTokenService::PURPOSE_SETUP);

        $emailSent = false;
        try {
            Mail::to($user->email)->send(new TeamInvitationMail(
                $user,
                $setupUrl,
                $request->user()?->name
            ));
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::warning('Failed to send team invitation email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'تم إنشاء المستخدم وإرسال رابط التفعيل بنجاح / User created and activation link sent',
            'user' => new UserResource($user),
            'email_sent' => $emailSent,
        ], 201);
    }

    public function update(UserUpdateRequest $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        // Only admin/owner can change role
        if (isset($validated['role']) && ! $request->user()->isAdmin()) {
            unset($validated['role']);
        }

        // Only an owner can appoint another owner
        if (($validated['role'] ?? null) === 'owner' && ! $user->isOwner() && ! $request->user()->isOwner()) {
            return response()->json([
                'message' => 'تعيين مالك جديد متاح للمالك فقط / Only an owner can appoint an owner.',
            ], 403);
        }

        // Owner protection
        if ($user->isOwner() && isset($validated['role']) && $validated['role'] !== 'owner') {
            return response()->json([
                'message' => 'لا يمكن تغيير رتبة مالك المنظومة / Cannot change owner role.',
            ], 422);
        }

        $previousRole = $user->role;
        $user->update($validated);

        // A changed password must end the sessions opened with the old one (the current one stays).
        if (isset($validated['password'])) {
            $currentToken = PersonalAccessToken::findToken((string) $request->bearerToken());
            $user->tokens()->whereKeyNot($currentToken?->getKey() ?? 0)->delete();
        }

        if ($user->role !== $previousRole && $user->id !== $request->user()->id) {
            Notify::send(
                [$user],
                'user.role_changed',
                "تم تحديث صلاحيتك إلى: {$user->role}",
                "Your role was updated to: {$user->role}",
                '/settings',
                bodyAr: "قام {$request->user()->name} بتحديث دورك في المنظومة.",
                bodyEn: "{$request->user()->name} updated your workspace role.",
            );
        }

        AuditLog::log('user.updated', $user, [
            'updated_fields' => array_keys($validated),
        ]);

        return response()->json([
            'message' => 'تم تحديث بيانات المستخدم / User updated successfully',
            'user' => new UserResource($user),
        ]);
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        if ($user->isOwner()) {
            return response()->json([
                'message' => 'لا يمكن تعطيل حساب مالك المنظومة / Cannot deactivate owner account.',
            ], 422);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        } else {
            Notify::send(
                [$user],
                'user.reactivated',
                'تم إعادة تفعيل حسابك في Novixa WorkOS',
                'Your Novixa WorkOS account has been reactivated',
                '/dashboard',
            );
        }

        AuditLog::log('user.toggle_active', $user, [
            'is_active' => $user->is_active,
        ]);

        return response()->json([
            'message' => $user->is_active ? 'تم تفعيل الحساب' : 'تم تعطيل الحساب',
            'user' => new UserResource($user),
        ]);
    }

    public function sendInvitation(Request $request, User $user, PasswordTokenService $tokens): JsonResponse
    {
        $this->authorize('update', $user);

        $plainToken = $tokens->issue($user, PasswordTokenService::PURPOSE_SETUP);
        $setupUrl = $tokens->buildUrl($user->email, $plainToken, PasswordTokenService::PURPOSE_SETUP);

        $emailSent = false;
        $mailError = null;
        try {
            Mail::to($user->email)->send(new TeamInvitationMail(
                $user,
                $setupUrl,
                $request->user()?->name
            ));
            $emailSent = true;
        } catch (\Throwable $e) {
            $mailError = $e->getMessage();
            Log::warning('Failed to resend team invitation email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $mailError,
            ]);
        }

        Notification::create([
            'user_id' => $user->id,
            'type' => 'team_invitation',
            'title_ar' => 'تم إرسال دعوة دخول',
            'title_en' => 'Invitation sent',
            'body_ar' => 'تم إرسال رسالة دعوة إلى بريدك الإلكتروني.',
            'body_en' => 'An invitation email has been sent to your inbox.',
        ]);

        AuditLog::log('user.invited', $user, [
            'email' => $user->email,
            'invited_by' => $request->user()?->email,
            'email_sent' => $emailSent,
        ]);

        if (! $emailSent) {
            return response()->json([
                'message' => 'تعذر إرسال البريد الإلكتروني عبر الخادم / Failed to send invitation email',
                'email' => $user->email,
                'email_sent' => false,
                'error' => $mailError,
            ], 422);
        }

        return response()->json([
            'message' => 'تم إرسال الدعوة بنجاح / Invitation sent successfully',
            'email' => $user->email,
            'email_sent' => true,
        ]);
    }
}
