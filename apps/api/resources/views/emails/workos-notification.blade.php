<!DOCTYPE html>
<html dir="{{ $dir }}" lang="{{ $lang }}" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="color-scheme" content="light">
  <meta name="supported-color-schemes" content="light">
  <title>{{ $primaryTitle }}</title>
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
            <td style="background-color:#0F172A;padding:22px 32px;border-bottom:3px solid {{ $accentColor }};">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td align="{{ $isArabic ? 'right' : 'left' }}" style="vertical-align:middle;">
                    <span style="display:inline-block;background-color:#2563EB;color:#FFFFFF;font-weight:700;font-size:13px;padding:5px 11px;border-radius:8px;letter-spacing:0.3px;">Novixa</span>
                    <span style="color:#E2E8F0;font-weight:700;font-size:15px;margin:0 8px;vertical-align:middle;">WorkOS</span>
                  </td>
                  <td align="{{ $isArabic ? 'left' : 'right' }}" style="vertical-align:middle;">
                    <span style="display:inline-block;background-color:{{ $badgeBg }};color:{{ $badgeText }};font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;">
                      {{ $badgeLabel }}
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
                {{ $isArabic ? "مرحباً {$recipient->name}،" : "Hello {$recipient->name}," }}
              </p>

              <h1 style="margin:0 0 6px;font-size:20px;line-height:1.45;color:#0F172A;font-weight:700;">
                {{ $primaryTitle }}
              </h1>
              @if($secondaryTitle && $secondaryTitle !== $primaryTitle)
              <p style="margin:0 0 20px;font-size:13px;line-height:1.5;color:#64748B;">
                {{ $secondaryTitle }}
              </p>
              @else
              <div style="height:14px;"></div>
              @endif

              @if($primaryBody || $secondaryBody)
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;margin-bottom:24px;">
                <tr>
                  <td style="padding:18px 20px;{{ $isArabic ? 'border-right' : 'border-left' }}:4px solid {{ $accentColor }};">
                    @if($primaryBody)
                    <p style="margin:0;font-size:15px;line-height:1.7;color:#1E293B;">{!! nl2br(e($primaryBody)) !!}</p>
                    @endif
                    @if($secondaryBody && $secondaryBody !== $primaryBody)
                    <p style="margin:10px 0 0;font-size:13px;line-height:1.6;color:#64748B;">{!! nl2br(e($secondaryBody)) !!}</p>
                    @endif
                  </td>
                </tr>
              </table>
              @endif

              <!-- CTA Button -->
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                <tr>
                  <td align="center" style="border-radius:10px;background-color:{{ $accentColor }};">
                    <a href="{{ $actionUrl }}" target="_blank" style="display:inline-block;padding:12px 26px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:10px;">
                      {{ $ctaLabel }}
                    </a>
                  </td>
                </tr>
              </table>

              <!-- Fallback URL -->
              <p style="margin:0;font-size:12px;line-height:1.6;color:#64748B;">
                {{ $isArabic ? 'رابط مباشر:' : 'Direct link:' }}
                <a href="{{ $actionUrl }}" dir="ltr" style="color:#2563EB;text-decoration:underline;word-break:break-all;">{{ $actionUrl }}</a>
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td align="{{ $isArabic ? 'right' : 'left' }}" style="background-color:#F8FAFC;padding:18px 32px;border-top:1px solid #E2E8F0;">
              <p style="margin:0 0 4px;font-size:12px;font-weight:700;color:#334155;">Novixa WorkOS — Engineered for Growth</p>
              <p style="margin:0;font-size:11px;color:#94A3B8;">
                {{ $isArabic ? 'إشعار تلقائي من منظومة العمل الداخلية لشركة نوڤيكسا.' : 'Automated notification from Novixa WorkOS.' }}
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
