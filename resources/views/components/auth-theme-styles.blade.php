@php
    $__authTheme = \App\Models\Setting::get('store_theme', 'indigo');
@endphp

@once
    @if ($__authTheme === 'ocean')
        <style>
            /* Ocean Glass: auth pages */
            .auth-page { background: transparent; }

            .auth-page > div {
                background: linear-gradient(135deg, rgba(196,240,255,0.22) 0%, rgba(140,220,255,0.08) 30%, rgba(8,80,130,0.30) 65%, rgba(4,40,75,0.42) 100%);
                backdrop-filter: blur(28px) saturate(220%) brightness(1.05);
                -webkit-backdrop-filter: blur(28px) saturate(220%) brightness(1.05);
                border-color: rgba(210,245,255,0.3);
                box-shadow: 0 12px 34px rgba(0,20,40,0.4), inset 0 1.5px 2px rgba(255,255,255,0.4);
            }

            .auth-page > div :is(.text-gray-900, .text-gray-800, .text-gray-700) { color: var(--ocean-text, #d8e2ff); }
            .auth-page > div :is(.text-gray-600, .text-gray-500, .text-gray-400) { color: var(--ocean-text-muted, #a9c3e8); }
            .auth-page > div :is(.border-gray-100, .border-gray-200, .border-gray-300) { border-color: rgba(255,255,255,0.2); }

            /* Social buttons + links: keep text readable on hover */
            .auth-page > div a.justify-center:hover { background: rgba(255,255,255,0.12); }
            .auth-page > div a:hover { color: #ffffff; }

            /* Inputs stay light and readable */
            .auth-page :is(input, textarea, select) { color: #1f2937; }
        </style>
    @elseif ($__authTheme === 'glass')
        <style>
            /* Glass: auth pages. Frosted near-white card = readable in every glass_style */
            .auth-page {
                background: transparent;
                --color-primary-50: #EEF2FF;
                --color-primary-100: #E0E7FF;
                --color-primary-500: #6366F1;
                --color-primary-600: #4F46E5;
                --color-primary-700: #4338CA;
                --color-primary-800: #3730A3;
            }

            .auth-page > div {
                background: rgba(255,255,255,0.92);
                backdrop-filter: blur(18px) saturate(160%);
                -webkit-backdrop-filter: blur(18px) saturate(160%);
                border-color: rgba(255,255,255,0.55);
                border-radius: 24px;
                box-shadow: 0 18px 48px rgba(10,20,50,0.28);
            }

            /* Inputs: the glass CSS sets a light text colour, so force readable colours */
            .auth-page :is(input, textarea, select) {
                color: #111827 !important;
                -webkit-text-fill-color: #111827 !important;
                caret-color: #111827;
                background-color: #ffffff !important;
                border-color: #d1d5db;
            }
            .auth-page :is(input, textarea)::placeholder {
                color: #9ca3af !important;
                -webkit-text-fill-color: #9ca3af !important;
            }

            /* Browser autofill paints its own colours; override them */
            .auth-page input:-webkit-autofill,
            .auth-page input:-webkit-autofill:hover,
            .auth-page input:-webkit-autofill:focus {
                -webkit-text-fill-color: #111827 !important;
                -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
                caret-color: #111827;
            }

            /* Visible focus ring (replaces the glass cyan glow) */
            .auth-page :is(input, textarea, select):focus {
                border-color: #4F46E5;
                box-shadow: 0 0 0 3px rgba(79,70,229,0.25);
                outline: none;
            }

            /* Checkbox stays visible */
            .auth-page input[type="checkbox"] {
                background-color: #ffffff !important;
                border: 1px solid #9ca3af;
            }

            @media (max-width: 639px) {
                .auth-page { padding-bottom: 6rem; } /* clear the mobile dock */
            }
        </style>
    @endif
@endonce
