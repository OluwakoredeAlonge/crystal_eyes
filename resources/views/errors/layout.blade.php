@php
    // $code, $title, $lines (Snellen-chart rows), $joke, $help are set by each error view.
    $clinic = config('app.name', 'Crystal Eye Clinic');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $title }} · {{ $clinic }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f1f5f9;color:#1b2430}
        .card{width:100%;max-width:640px;background:#fff;border-radius:18px;box-shadow:0 10px 40px rgba(15,42,46,.12);overflow:hidden}
        .top{background:#0e2a2e;color:#99f6e4;padding:14px 24px;display:flex;align-items:center;gap:10px;font-weight:700;letter-spacing:.2px}
        .top svg{flex:none}
        .body{padding:32px 32px 28px;display:grid;gap:26px}
        @media(min-width:560px){.body{grid-template-columns:auto 1fr;align-items:center}}
        /* the eye chart: rows shrink like a real Snellen chart */
        .chart{font-family:"Courier New",ui-monospace,monospace;font-weight:800;letter-spacing:.35em;text-align:center;line-height:1.05;color:#0f172a;padding:18px 22px;border:2px solid #e2e8f0;border-radius:12px;background:#fafafa;min-width:170px}
        .chart div:nth-child(1){font-size:54px}.chart div:nth-child(2){font-size:38px}.chart div:nth-child(3){font-size:27px}.chart div:nth-child(4){font-size:19px;color:#334155}.chart div:nth-child(5){font-size:13px;color:#475569}
        .code{font-size:13px;font-weight:800;color:#0f766e;letter-spacing:.14em;text-transform:uppercase}
        h1{margin:4px 0 8px;font-size:26px;line-height:1.15}
        p{margin:0 0 10px;color:#475569;line-height:1.5}
        .joke{margin-top:14px;padding:11px 14px;border-left:3px solid #14b8a6;background:#f0fdfa;color:#115e59;border-radius:0 8px 8px 0;font-size:14px;font-style:italic}
        .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
        a.btn,button.btn{font:inherit;font-weight:700;padding:10px 16px;border-radius:9px;border:1px solid #cdd5df;background:#fff;color:#1b2430;text-decoration:none;cursor:pointer}
        a.btn.primary,button.btn.primary{background:#0f766e;border-color:#0f766e;color:#fff}
        .foot{padding:12px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b}
    </style>
</head>
<body>
<div class="card">
    <div class="top">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
        {{ $clinic }}
    </div>
    <div class="body">
        <div class="chart" aria-hidden="true">@foreach ($lines as $l)<div>{{ $l }}</div>@endforeach</div>
        <div>
            <div class="code">Error {{ $code }}</div>
            <h1>{{ $title }}</h1>
            <p>{{ $help }}</p>
            @isset($detail)@if ($detail)<p><b>{{ $detail }}</b></p>@endif @endisset
            <div class="joke">{{ $joke }}</div>
            <div class="actions">
                @yield('actions')
            </div>
        </div>
    </div>
    <div class="foot">If this keeps happening, tell the clinic owner what you were doing when it appeared.</div>
</div>
</body>
</html>
