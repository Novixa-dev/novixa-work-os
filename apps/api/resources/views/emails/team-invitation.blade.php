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
  <div style="display:none;font-size:1px;color:#F1F5F9;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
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
                    <span style="display:inline-block;background-color:#1E293B;color:#5EEAD4;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;border:1px solid #334155;">
                      {{ $isArabic ? 'دعوة انضمام' : 'TEAM INVITATION' }}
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
                {{ $isArabic ? 'حسابك جاهز في منظومة Novixa WorkOS' : 'Your Novixa WorkOS account is ready' }}
              </h1>
              <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#334155;">
                {{ $isArabic
                    ? 'تمت دعوتك للانضمام إلى مساحة العمل الداخلية لإدارة المشاريع والمهام والعملاء.'
                    : 'You have been invited to join the internal workspace for projects, tasks, and operations.' }}
              </p>

              @if($invitedBy)
              <p style="margin:0 0 20px;font-size:13px;color:#475569;background-color:#F8FAFC;padding:10px 14px;border-radius:8px;border:1px solid #E2E8F0;">
                {{ $isArabic ? 'تمت الدعوة بواسطة:' : 'Invited by:' }}
                <strong style="color:#0F172A;">{{ $invitedBy }}</strong>
              </p>
              @endif

              <!-- Credentials Box -->
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;margin-bottom:24px;">
                <tr>
                  <td style="padding:20px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                      <tr>
                        <td style="padding-bottom:12px;border-bottom:1px solid #E2E8F0;">
                          <span style="display:block;font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:4px;">
                            {{ $isArabic ? 'البريد الإلكتروني' : 'Email Address' }}
                          </span>
                          <span dir="ltr" style="display:inline-block;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:14px;color:#0F172A;font-weight:700;">
                            {{ $user->email }}
                          </span>
                        </td>
                      </tr>
                      <tr>
                        <td style="padding-top:12px;padding-bottom:12px;border-bottom:1px solid #E2E8F0;">
                          <span style="display:block;font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:4px;">
                            {{ $isArabic ? 'الدور والصلاحية' : 'Workspace Role' }}
                          </span>
                          <span style="display:inline-block;background-color:#DBEAFE;color:#1D4ED8;font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px;">
                            {{ $roleLabel }}
                          </span>
                        </td>
                      </tr>
                      <tr>
                        <td style="padding-top:12px;">
                          <span style="display:block;font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:4px;">
                            {{ $isArabic ? 'كلمة المرور' : 'Password' }}
                          </span>
                          @if($plainPassword)
                            <code dir="ltr" style="display:inline-block;background-color:#FFFFFF;border:1px solid #CBD5E1;padding:6px 12px;border-radius:8px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:14px;color:#0F172A;font-weight:700;">{{ $plainPassword }}</code>
                            <span style="display:block;margin-top:6px;font-size:12px;color:#D97706;">
                              {{ $isArabic ? 'يُرجى تغيير كلمة المرور المؤقتة بعد تسجيل الدخول الأول.' : 'Please change this temporary password after your first sign-in.' }}
                            </span>
                          @else
                            <span style="font-size:13px;color:#475569;">
                              {{ $isArabic ? 'استخدم كلمة المرور الحالية الخاصة بحسابك.' : 'Sign in using your existing account password.' }}
                            </span>
                          @endif
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <!-- CTA Button -->
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                <tr>
                  <td align="center" style="border-radius:10px;background-color:#2563EB;">
                    <a href="{{ $loginUrl }}" target="_blank" style="display:inline-block;padding:13px 28px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:10px;">
                      {{ $isArabic ? 'تسجيل الدخول إلى المنصة' : 'Sign In to Novixa WorkOS' }}
                    </a>
                  </td>
                </tr>
              </table>

              <!-- Fallback URL -->
              <p style="margin:0;font-size:12px;line-height:1.6;color:#64748B;">
                {{ $isArabic ? 'إذا لم يعمل الزر، انسخ الرابط التالي في المتصفح:' : 'If the button does not work, copy and paste this link:' }}<br>
                <a href="{{ $loginUrl }}" dir="ltr" style="color:#2563EB;text-decoration:underline;word-break:break-all;">{{ $loginUrl }}</a>
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td align="{{ $isArabic ? 'right' : 'left' }}" style="background-color:#F8FAFC;padding:20px 32px;border-top:1px solid #E2E8F0;">
              <p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#334155;">Novixa WorkOS — Engineered for Growth</p>
              <p style="margin:0;font-size:11px;color:#94A3B8;">
                {{ $isArabic ? 'رسالة آلية من منظومة العمل الداخلية لشركة نوڤيكسا.' : 'Automated message from Novixa internal workspace.' }}
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
