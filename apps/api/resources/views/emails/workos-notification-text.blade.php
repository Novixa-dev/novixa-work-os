{{ $isArabic ? "مرحباً {$recipient->name}،" : "Hello {$recipient->name}," }}

[{{ $badgeLabel }}] {{ $primaryTitle }}
@if($secondaryTitle && $secondaryTitle !== $primaryTitle)
{{ $secondaryTitle }}
@endif
@if($primaryBody)

{{ $primaryBody }}
@endif
@if($secondaryBody && $secondaryBody !== $primaryBody)

{{ $secondaryBody }}
@endif

{{ $ctaLabel }}: {{ $actionUrl }}

--
Novixa WorkOS — Engineered for Growth
