<!DOCTYPE html>
<html dir="{{ $dir }}" lang="{{ $lang }}" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="color-scheme" content="light">
  <meta name="supported-color-schemes" content="light">
  <title>{{ $subjectText }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F1F5F9;font-family:'Cairo','IBM Plex Sans Arabic','Inter','Segoe UI',Tahoma,Arial,sans-serif;color:#0F172A;-webkit-font-smoothing:antialiased;">
  <!-- Preheader -->
  <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
    {{ $preheader }}
  </div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F1F5F9;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background-color:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E2E8F0;box-shadow:0 4px 20px rgba(15,23,42,0.06);">
          <!-- Top Brand Header -->
          <tr>
            <td style="background-color:#0F172A;padding:24px 32px;border-bottom:3px solid #2563EB;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td align="{{ $isArabic ? 'right' : 'left' }}" style="vertical-align:middle;">
                    <span style="display:inline-block;background-color:#2563EB;color:#FFFFFF;font-weight:700;font-size:14px;padding:6px 12px;border-radius:8px;letter-spacing:0.3px;">Novixa</span>
                    <span style="color:#E2E8F0;font-weight:700;font-size:16px;margin:0 8px;vertical-align:middle;">WorkOS</span>
                  </td>
                  <td align="{{ $isArabic ? 'left' : 'right' }}" style="vertical-align:middle;">
                    <span style="display:inline-block;background-color:#1E293B;color:#93C5FD;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;border:1px solid #334155;">
                      {{ $isArabic ? 'أمان الحساب' : 'ACCOUNT SECURITY' }}
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Main Content -->
          <tr>
            <td align="{{ $isArabic ? 'right' : 'left' }}" style="padding:32px;">
              <p style="margin:0 0 8px;font-size:14px;color:#64748B;font-weight:600;">
                {{ $isArabic ? "مرحباً {$user->name}،" : "Hello {$user->name}," }}
              </p>
              <h1 style="margin:0 0 12px;font-size:22px;line-height:1.4;color:#0F172A;font-weight:700;">
                {{ $isArabic ? 'طلب إعادة تعيين كلمة المرور' : 'Reset your Novixa WorkOS password' }}
              </h1>
              <p style="margin:0 0 24px;font-size:15px;line-height:1.7;color:#334155;">
                {{ $isArabic
                    ? 'تلقّينا طلباً لإعادة تعيين كلمة المرور لحسابك. اضغط على الزر أدناه لاختيار كلمة مرور جديدة وآمنة:'
                    : 'We received a request to reset the password for your account. Click the button below to choose a new password:' }}
              </p>

              <!-- CTA Button -->
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                <tr>
                  <td align="center" style="border-radius:10px;background-color:#2563EB;">
                    <a href="{{ $resetUrl }}" target="_blank" style="display:inline-block;padding:13px 28px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:10px;">
                      {{ $isArabic ? 'إعادة تعيين كلمة المرور' : 'Reset Password' }}
                    </a>
                  </td>
                </tr>
              </table>

              <!-- Security Notice -->
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;margin-bottom:20px;">
                <tr>
                  <td style="padding:14px 18px;font-size:13px;line-height:1.65;color:#475569;">
                    {{ $isArabic
                        ? 'هذا الرابط مشفّر وصالح لمدة 60 دقيقة وللاستخدام مرة واحدة فقط. إذا لم تطلب إعادة تعيين كلمة المرور، يمكنك تجاهل هذه الرسالة بأمان.'
                        : 'This secure link expires in 60 minutes and can only be used once. If you did not request a password reset, you can safely ignore this email.' }}
                  </td>
                </tr>
              </table>

              <!-- Fallback URL -->
              <p style="margin:0;font-size:12px;line-height:1.6;color:#64748B;">
                {{ $isArabic ? 'إذا لم يعمل الزر، انسخ الرابط التالي في المتصفح:' : 'If the button does not work, copy and paste this link:' }}<br>
                <a href="{{ $resetUrl }}" dir="ltr" style="color:#2563EB;text-decoration:underline;word-break:break-all;">{{ $resetUrl }}</a>
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td align="{{ $isArabic ? 'right' : 'left' }}" style="background-color:#F8FAFC;padding:20px 32px;border-top:1px solid #E2E8F0;">
              <p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#334155;">Novixa WorkOS — Engineered for Growth</p>
              <p style="margin:0;font-size:11px;color:#94A3B8;">
                {{ $isArabic ? 'رسالة أمان آلية من منظومة العمل الداخلية لشركة نوڤيكسا.' : 'Automated security message from Novixa internal workspace.' }}
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
