@if (session()->has('success') || session()->has('error'))
    <div class="fixed z-[100] inset-x-4 top-4 sm:inset-x-auto sm:right-6 sm:top-6 flex flex-col gap-2.5 sm:w-96 pointer-events-none">

        @if (session()->has('success'))
            <div
                x-data="{ show: false }"
                x-init="requestAnimationFrame(() => show = true); setTimeout(() => show = false, 4200)"
                x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-6"
                x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave-end="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-6"
                class="pointer-events-auto relative overflow-hidden flex items-start gap-3 px-4 py-3.5 bg-white border border-green-200 rounded-2xl shadow-lg shadow-green-900/10"
                style="display: none;"
            >
                <div class="w-8 h-8 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-gray-900">Success</p>
                    <p class="text-xs text-gray-500 mt-0.5 break-words">{{ session('success') }}</p>
                </div>
                <button type="button" @click="show = false" class="text-gray-300 hover:text-gray-500 shrink-0 p-0.5 transition">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>

                <div class="absolute bottom-0 left-0 h-[3px] bg-green-500 rounded-full toast-progress-bar"></div>
            </div>
        @endif

        @if (session()->has('error'))
            <div
                x-data="{ show: false }"
                x-init="requestAnimationFrame(() => show = true); setTimeout(() => show = false, 6200)"
                x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-6"
                x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
                x-transition:leave-end="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-6"
                class="pointer-events-auto relative overflow-hidden flex items-start gap-3 px-4 py-3.5 bg-white border border-red-200 rounded-2xl shadow-lg shadow-red-900/10"
                style="display: none;"
            >
                <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-sm font-bold text-gray-900">Something went wrong</p>
                    <p class="text-xs text-gray-500 mt-0.5 break-words">{{ session('error') }}</p>
                </div>
                <button type="button" @click="show = false" class="text-gray-300 hover:text-gray-500 shrink-0 p-0.5 transition">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>

                <div class="absolute bottom-0 left-0 h-[3px] bg-red-500 rounded-full toast-progress-bar" style="animation-duration: 6s;"></div>
            </div>
        @endif
    </div>

    @once
        <style>
            @keyframes toast-progress-shrink {
                from { width: 100%; }
                to { width: 0%; }
            }
            .toast-progress-bar {
                animation: toast-progress-shrink 4s linear forwards;
            }
        </style>
    @endonce
@endif
