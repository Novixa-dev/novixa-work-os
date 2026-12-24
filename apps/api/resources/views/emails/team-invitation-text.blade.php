{{ $isArabic ? "مرحباً {$user->name}،" : "Hello {$user->name}," }}

{{ $isArabic ? 'حسابك جاهز في منظومة Novixa WorkOS.' : 'Your Novixa WorkOS account is ready.' }}
@if($invitedBy)

{{ $isArabic ? "تمت الدعوة بواسطة: {$invitedBy}" : "Invited by: {$invitedBy}" }}
@endif

{{ $isArabic ? "البريد الإلكتروني: {$user->email}" : "Email: {$user->email}" }}
{{ $isArabic ? "الدور: {$roleLabel}" : "Role: {$roleLabel}" }}
@if($plainPassword)
{{ $isArabic ? "كلمة المرور المؤقتة: {$plainPassword}" : "Temporary Password: {$plainPassword}" }}
@else
{{ $isArabic ? 'استخدم كلمة المرور الحالية الخاصة بحسابك.' : 'Sign in using your existing account password.' }}
@endif

{{ $isArabic ? 'تسجيل الدخول:' : 'Sign in:' }} {{ $loginUrl }}

--
Novixa WorkOS — Engineered for Growth
