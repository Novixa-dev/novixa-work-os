{{ $isArabic ? "مرحباً {$user->name}،" : "Hello {$user->name}," }}

{{ $isArabic ? 'تلقّينا طلباً لإعادة تعيين كلمة المرور لحسابك في Novixa WorkOS.' : 'We received a request to reset your Novixa WorkOS password.' }}

{{ $isArabic ? 'استخدم الرابط التالي لإعداد كلمة مرور جديدة (صالح لمدة 60 دقيقة وللاستخدام مرة واحدة):' : 'Use the secure link below to choose a new password (valid for 60 minutes, single-use):' }}
{{ $resetUrl }}

{{ $isArabic ? 'إذا لم تطلب ذلك، يمكنك تجاهل هذه الرسالة بأمان.' : 'If you did not request this, you can safely ignore this message.' }}

--
Novixa WorkOS — Engineered for Growth
