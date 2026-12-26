{{ $isArabic ? "مرحباً {$user->name}،" : "Hello {$user->name}," }}

{{ $isArabic ? 'حسابك جاهز في منظومة Novixa WorkOS.' : 'Your Novixa WorkOS account is ready.' }}
@if($invitedBy)

{{ $isArabic ? "تمت الدعوة بواسطة: {$invitedBy}" : "Invited by: {$invitedBy}" }}
@endif

{{ $isArabic ? "البريد الإلكتروني: {$user->email}" : "Email: {$user->email}" }}
{{ $isArabic ? "الدور: {$roleLabel}" : "Role: {$roleLabel}" }}

@if($hasSetupLink)
{{ $isArabic ? 'تفعيل الحساب وتعيين كلمة المرور الخاصة بك (صالح لمدة 48 ساعة وللاستخدام مرة واحدة):' : 'Activate your account and set your own password (valid for 48 hours, single-use):' }}
{{ $actionUrl }}
@else
{{ $isArabic ? 'تسجيل الدخول:' : 'Sign in:' }} {{ $actionUrl }}
@endif

--
Novixa WorkOS — Engineered for Growth
