@if (! empty($profit))
    <div class="mt-1 text-[10px] font-bold font-mono {{ $profit['value'] < 0 ? 'text-red-600' : 'text-emerald-700' }}"
         title="{{ $profit['kind'] === 'actual'
             ? 'Actual profit: collected − courier charges − product cost (from the settlement)'
             : 'Estimate: order total − quoted courier fees − product cost. Updates after settlement.' }}">
        {{ $profit['kind'] === 'actual' ? 'Profit' : 'Est.' }} ৳{{ number_format($profit['value'], 0) }}
    </div>
@endif
