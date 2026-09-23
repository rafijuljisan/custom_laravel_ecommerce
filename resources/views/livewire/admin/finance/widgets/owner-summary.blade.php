<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="px-6 py-5 border-b border-gray-100">
        <h2 class="text-base font-bold text-gray-900">Owners</h2>
        <p class="text-xs text-gray-400 mt-0.5">Distributed and withdrawn are tracked separately — withdrawing does not reduce a future distribution.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-50">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="px-6 py-3 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Owner</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Share</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Distributed</th>
                    <th class="px-6 py-3 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Withdrawn</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($rows as $row)
                    <tr>
                        <td class="px-6 py-3 text-sm font-bold text-gray-900">{{ $row['name'] }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-600">{{ number_format($row['percentage'], 2) }}%</td>
                        <td class="px-6 py-3 text-sm font-bold text-right text-emerald-700">{{ $symbol }}{{ number_format($row['distributed'], 2) }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-600">{{ $symbol }}{{ number_format($row['withdrawn'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-gray-400">No ownership split set yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
