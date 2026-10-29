@props(['source' => null])

@php
    $key   = $source ?: null;
    $label = \App\Services\TrafficSource::label($key);

    $classes = match ($key) {
        'facebook_ads'      => 'bg-blue-100 text-blue-800 border-blue-200',
        'tiktok_ads'        => 'bg-slate-900 text-white border-slate-900',
        'google_ads'        => 'bg-amber-100 text-amber-800 border-amber-200',
        'messenger_ads'     => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'messenger'         => 'bg-sky-100 text-sky-800 border-sky-200',
        'whatsapp'          => 'bg-green-100 text-green-800 border-green-200',
        'phone'             => 'bg-teal-100 text-teal-800 border-teal-200',
        'facebook_organic'  => 'bg-blue-50 text-blue-700 border-blue-200',
        'instagram_organic' => 'bg-pink-50 text-pink-700 border-pink-200',
        'tiktok_organic'    => 'bg-slate-100 text-slate-700 border-slate-300',
        'youtube'           => 'bg-red-50 text-red-700 border-red-200',
        'google_organic'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'email'             => 'bg-purple-50 text-purple-700 border-purple-200',
        'referral'          => 'bg-orange-50 text-orange-700 border-orange-200',
        'direct'            => 'bg-gray-100 text-gray-700 border-gray-200',
        'manual_other'      => 'bg-violet-50 text-violet-700 border-violet-200',
        default             => 'bg-gray-50 text-gray-400 border-gray-200',
    };

    $icon = match ($key) {
        'facebook_ads', 'facebook_organic' => '📘',
        'tiktok_ads', 'tiktok_organic'     => '🎵',
        'google_ads', 'google_organic'     => '🔍',
        'messenger_ads', 'messenger'       => '💬',
        'whatsapp'                         => '🟢',
        'phone'                            => '📞',
        'instagram_organic'                => '📸',
        'youtube'                          => '▶️',
        'email'                            => '✉️',
        'referral'                         => '🔗',
        'direct'                           => '➡️',
        default                            => '•',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-[10px] font-bold px-1.5 py-0.5 rounded border whitespace-nowrap ' . $classes]) }}
      title="{{ $label }}">{{ $icon }} {{ $label }}</span>
