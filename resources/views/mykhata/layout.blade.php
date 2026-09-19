{{-- resources/views/mykhata/layout.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<meta name="robots" content="index, follow">
<link rel="canonical" href="{{ url()->current() }}">
<style>
:root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --brand:#2563eb; --bg:#f9fafb; }
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: #fff; line-height: 1.7; }
a { color: var(--brand); }
.wrap { max-width: 820px; margin: 0 auto; padding: 0 20px; }
header.site { border-bottom: 1px solid var(--line); padding: 16px 0; }
header.site .wrap { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.brand { font-weight: 800; font-size: 1.15rem; color: var(--ink); text-decoration: none; }
nav.site a { margin-left: 16px; font-size: .92rem; text-decoration: none; font-weight: 600; }
main { padding: 40px 0 56px; }
h1 { font-size: 2rem; line-height: 1.25; margin-bottom: 12px; }
h2 { font-size: 1.2rem; margin: 32px 0 10px; }
p, ul { margin-bottom: 14px; }
ul { padding-left: 22px; }
li { margin-bottom: 6px; }
.lede { font-size: 1.1rem; color: var(--muted); }
.card { background: var(--bg); border: 1px solid var(--line); border-radius: 12px; padding: 20px; margin: 20px 0; }
.meta { color: var(--muted); font-size: .88rem; margin-bottom: 20px; }
footer.site { border-top: 1px solid var(--line); padding: 24px 0; font-size: .85rem; color: var(--muted); }
footer.site a { margin-right: 14px; }
</style>
</head>
<body>

<header class="site">
  <div class="wrap">
    <a href="{{ route('mykhata.home') }}" class="brand">MyKhata</a>
    <nav class="site">
      <a href="{{ route('mykhata.home') }}">Home</a>
      <a href="{{ route('mykhata.privacy') }}">Privacy Policy</a>
      <a href="{{ route('mykhata.terms') }}">Terms of Service</a>
    </nav>
  </div>
</header>

<main>
  <div class="wrap">
    @yield('content')
  </div>
</main>

<footer class="site">
  <div class="wrap">
    <a href="{{ route('mykhata.home') }}">MyKhata</a>
    <a href="{{ route('mykhata.privacy') }}">Privacy Policy</a>
    <a href="{{ route('mykhata.terms') }}">Terms of Service</a>
    <p style="margin-top:10px;">&copy; {{ date('Y') }} MyKhata. Published by LikeyShop.</p>
  </div>
</footer>

</body>
</html>
