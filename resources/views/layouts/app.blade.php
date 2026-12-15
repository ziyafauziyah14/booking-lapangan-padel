<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Padel Booking')</title>
  <style>
    :root{--hijau:#0f766e;--gelap:#115e59;--muda:#ccfbf1;--garis:#e5e7eb}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Segoe UI',sans-serif;background:#f3f4f6;color:#1f2937}
    .navbar{background:var(--hijau);color:#fff;padding:14px 24px;display:flex;justify-content:space-between;align-items:center}
    .navbar button{background:none;border:0;color:#fff;cursor:pointer;font-size:14px;margin-left:12px}
    .container{max-width:1000px;margin:24px auto;padding:0 16px}
    .card{background:#fff;border-radius:12px;padding:20px;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,.08)}
    .auth{min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--gelap),var(--hijau))}
    .auth .card{width:100%;max-width:400px}
    label{display:block;font-size:13px;font-weight:600;margin:12px 0 4px}
    input,select{width:100%;padding:10px;border:1px solid var(--garis);border-radius:8px}
    .btn{width:100%;margin-top:16px;padding:11px;background:var(--hijau);color:#fff;border:0;border-radius:8px;font-weight:600;cursor:pointer}
    .err{background:#fee2e2;color:#991b1b;padding:8px 12px;border-radius:8px;margin-top:10px;font-size:14px}
    .ok{background:#dcfce7;color:#166534;padding:8px 12px;border-radius:8px;margin-top:10px;font-size:14px}
    table{width:100%;border-collapse:collapse;font-size:14px}
    th{background:var(--muda);text-align:left}
    th,td{padding:10px 12px;border-bottom:1px solid var(--garis)}
    a{color:var(--hijau);font-weight:600}
  </style>
</head>
<body>
@auth
  <div class="navbar">
    <strong>🎾 Padel Booking | {{ ucfirst(auth()->user()->role) }}</strong>
    <form method="post" action="{{ route('logout') }}">@csrf
      <span>Halo, {{ auth()->user()->name }}</span><button type="submit">Logout</button>
    </form>
  </div>
  <div class="container">
    @if(auth()->user()->role === 'user' && request()->routeIs('user.booking'))
      <nav style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px">
        <a href="{{ route('user.payment') }}">Pembayaran</a>
        <a href="{{ route('user.invoice') }}">Invoice</a>
      </nav>
    @endif
    @yield('content')
  </div>
@else
  @yield('content')
@endauth
</body>
</html>
