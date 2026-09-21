<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-gray-100">
        <h2 class="text-base font-bold text-gray-900">Recent Ledger Activity</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Account</th>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Description</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($entries as $entry)
                    <tr class="hover:bg-gray-50/60 transition-colors">
                        <td class="px-6 py-3 text-xs font-medium text-gray-500">{{ $entry->entry_date->format('M j, Y') }}</td>
                        <td class="px-6 py-3 text-sm font-semibold text-gray-700">{{ $entry->entry_type_label }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $entry->account?->name ?? '—' }}</td>
                        <td class="px-6 py-3 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($entry->description, 60) }}</td>
                        <td class="px-6 py-3 text-sm font-black text-right {{ $entry->direction === 'in' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $entry->direction === 'in' ? '+' : '−' }}{{ $symbol }}{{ number_format((float) $entry->amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-400">No ledger entries yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
