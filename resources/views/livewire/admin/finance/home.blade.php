<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Finance Overview</h1>
            <p class="text-sm text-gray-500 mt-1">Your accounts, periods and money movements in one place.</p>
        </div>
        <div class="flex items-center gap-3">
            @can('finance_accounts.view')
                <a href="{{ route('admin.finance.accounts') }}"
                   class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 text-sm font-bold rounded-xl hover:bg-gray-50 transition shadow-sm">
                    Accounts
                </a>
            @endcan
        </div>
    </div>

    @php
        $spanClasses = [
            'normal' => '',
            'wide'   => 'xl:col-span-2',
            'full'   => 'xl:col-span-3',
        ];
    @endphp

    @if ($widgets->isEmpty())
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-10 text-center text-sm text-gray-400">
            Nothing to show yet. Ask an owner to grant you finance permissions.
        </div>
    @else
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            @foreach ($widgets as $widget)
                <div class="{{ $spanClasses[$widget['span'] ?? 'normal'] ?? '' }}">
                    @livewire($widget['component'], [], key('finance-widget-' . $widget['key']))
                </div>
            @endforeach
        </div>
    @endif
</div>
