{{-- resources/views/landing/thank-you.blade.php --}}
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>অর্ডার সফল হয়েছে</title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
@php
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
    $themeMap = [
        'indigo' => ['50'=>'#EEF2FF','100'=>'#E0E7FF','500'=>'#6366F1','600'=>'#4F46E5','700'=>'#4338CA','800'=>'#3730A3'],
        'blue'   => ['50'=>'#EFF6FF','100'=>'#DBEAFE','500'=>'#3B82F6','600'=>'#2563EB','700'=>'#1D4ED8','800'=>'#1E40AF'],
        'orange' => ['50'=>'#FFF7ED','100'=>'#FFEDD5','500'=>'#F97316','600'=>'#EA580C','700'=>'#C2410C','800'=>'#9A3412'],
        'green'  => ['50'=>'#ECFDF5','100'=>'#D1FAE5','500'=>'#10B981','600'=>'#059669','700'=>'#047857','800'=>'#065F46'],
        'red'    => ['50'=>'#FFF1F2','100'=>'#FFE4E6','500'=>'#F43F5E','600'=>'#E11D48','700'=>'#BE123C','800'=>'#9F1239'],
    ];
    $c = $themeMap[$theme] ?? $themeMap['indigo'];
    $storeName = \App\Models\Setting::get('store_name', 'ShopBD');
    $whatsapp  = \App\Models\Setting::get('whatsapp');
    $whatsappDigits = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
@endphp
:root {
  --p-50: {{ $c['50'] }}; --p-100: {{ $c['100'] }}; --p-500: {{ $c['500'] }};
  --p-600: {{ $c['600'] }}; --p-700: {{ $c['700'] }}; --p-800: {{ $c['800'] }};
}
* { box-sizing: border-box; }
body {
  font-family: 'Hind Siliguri', system-ui, sans-serif; background: #f8f9fc; margin: 0;
  min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem;
}
.box {
  max-width: 460px; width: 100%; background: #fff; border-radius: 20px; padding: 2.5rem 2rem;
  box-shadow: 0 4px 24px rgba(0,0,0,.08); text-align: center;
}
.icon {
  width: 72px; height: 72px; background: var(--p-50); border: 2px solid var(--p-100);
  border-radius: 50%; display: flex; align-items: center; justify-content: center;
  margin: 0 auto 1.25rem; font-size: 2.2rem;
}
h1 { font-size: 1.35rem; margin: 0 0 .6rem; font-weight: 800; color: #1f2937; }
p.sub { color: #6b7280; font-size: .95rem; margin: 0 0 1.5rem; line-height: 1.6; }
.order-card {
  background: var(--p-50); border: 1px dashed var(--p-100); border-radius: 12px;
  padding: 1.1rem; margin-bottom: 1.5rem;
}
.order-card .label { font-size: .78rem; color: var(--p-800); font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
.order-card .value { font-size: 1.3rem; font-weight: 800; color: var(--p-700); margin-top: .2rem; }
.steps { text-align: left; margin-bottom: 1.75rem; }
.steps .step { display: flex; gap: .75rem; align-items: flex-start; padding: .6rem 0; font-size: .88rem; color: #4b5563; }
.steps .num {
  flex-shrink: 0; width: 24px; height: 24px; border-radius: 50%; background: var(--p-600); color: #fff;
  font-size: .75rem; font-weight: 800; display: flex; align-items: center; justify-content: center;
}
.actions { display: flex; flex-direction: column; gap: .7rem; }
.btn-primary {
  display: flex; align-items: center; justify-content: center; gap: .5rem;
  background: #25D366; color: #fff; padding: .9rem; border-radius: 10px; font-weight: 700; font-size: .95rem;
}
.btn-primary svg { width: 18px; height: 18px; fill: #fff; }
.btn-secondary {
  display: block; background: var(--p-50); color: var(--p-700); padding: .9rem; border-radius: 10px;
  font-weight: 700; font-size: .95rem; border: 1px solid var(--p-100);
}
.foot-note { margin-top: 1.5rem; font-size: .78rem; color: #9ca3af; }
</style>
</head>
<body>
<div class="box">
  <div class="icon">✅</div>
  <h1>ধন্যবাদ! আপনার অর্ডারটি সফল হয়েছে</h1>
  <p class="sub">আমাদের প্রতিনিধি শীঘ্রই আপনার সাথে যোগাযোগ করে অর্ডারটি কনফার্ম করবেন।</p>

  <div class="order-card">
    <div class="label">অর্ডার নম্বর</div>
    <div class="value">{{ $order->order_number }}</div>
  </div>

  <div class="steps">
    <div class="step"><span class="num">1</span><span>আমাদের টিম আপনার ফোনে কল করে অর্ডার কনফার্ম করবে।</span></div>
    <div class="step"><span class="num">2</span><span>পণ্যটি প্যাক করে আপনার ঠিকানায় পাঠানো হবে।</span></div>
    <div class="step"><span class="num">3</span><span>পণ্য হাতে পেয়ে ক্যাশ অন ডেলিভারিতে মূল্য পরিশোধ করুন।</span></div>
  </div>

  <div class="actions">
    @if($whatsappDigits)
    <a href="https://wa.me/{{ $whatsappDigits }}?text={{ urlencode('আমার অর্ডার নম্বর: ' . $order->order_number) }}" target="_blank" rel="noopener" class="btn-primary">
      <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347M12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0012.05 0z"/></svg>
      হোয়াটসঅ্যাপে যোগাযোগ করুন
    </a>
    @endif
    <a href="{{ route('home') }}" class="btn-secondary">আরও কেনাকাটা করুন</a>
  </div>

  <p class="foot-note">{{ $storeName }} — আপনার বিশ্বাসের প্রতিদান দিতে আমরা প্রতিশ্রুতিবদ্ধ</p>
</div>
</body>
</html>
