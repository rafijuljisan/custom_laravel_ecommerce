@props(['popup' => null])

@if ($popup)
    <div class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-black/60" wire:click="closeRepeatOrderPopup"></div>

        <div class="relative w-full overflow-y-auto rounded-2xl text-center shadow-2xl"
             style="max-width:440px; max-height:90vh; padding:clamp(20px, 6vw, 32px); background:#ffffff;">
            <p style="margin:0; font-size:clamp(18px, 5vw, 21px); font-weight:700; line-height:1.7; color:#111827;">
                {{ $popup['message'] }}
            </p>

            <div class="flex flex-col" style="gap:12px; margin-top:24px;">
                @if ($popup['call_url'])
                    <a href="{{ $popup['call_url'] }}" class="flex flex-col items-center justify-center rounded-xl bg-primary-600 hover:bg-primary-700"
                       style="min-height:68px; padding:10px 12px; color:#ffffff; line-height:1.35;">
                        <span style="font-size:clamp(16px, 4.5vw, 18px); font-weight:700;">📞 কল করুন</span>
                        <span style="font-size:clamp(20px, 6vw, 24px); font-weight:800; white-space:nowrap;">{{ $popup['call_number'] }}</span>
                    </a>
                @endif

                @if ($popup['whatsapp_url'])
                    <a href="{{ $popup['whatsapp_url'] }}" target="_blank" rel="noopener" class="flex flex-col items-center justify-center rounded-xl"
                       style="min-height:68px; padding:10px 12px; background:#15803d; color:#ffffff; line-height:1.35;">
                        <span style="font-size:clamp(16px, 4.5vw, 18px); font-weight:700;">💬 মেসেজ করুন</span>
                        <span style="font-size:clamp(20px, 6vw, 24px); font-weight:800; white-space:nowrap;">{{ $popup['whatsapp_number'] }}</span>
                    </a>
                @endif

                <button type="button" wire:click="closeRepeatOrderPopup" class="w-full rounded-xl"
                        style="min-height:48px; border:1px solid #d1d5db; font-size:17px; font-weight:700; color:#374151;">
                    বন্ধ করুন
                </button>
            </div>
        </div>
    </div>
@endif
