<div class="cv-page max-w-[1240px] mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 font-sans">

    {{-- Hero Section --}}
    <div class="text-center max-w-4xl mx-auto mb-20 lg:mb-28">
        <h1 class="text-4xl font-extrabold text-gray-900 tracking-tight sm:text-5xl lg:text-6xl mb-6">
            Discover <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-400">{{ $store_name }}</span>
        </h1>

        @if($store_slogan)
            <p class="text-xl sm:text-2xl text-gray-800 font-semibold mb-6">
                "{{ $store_slogan }}"
            </p>
        @endif

        <p class="text-lg text-gray-500 leading-relaxed max-w-2xl mx-auto">
            We are more than just an online retailer. We are a passionate team dedicated to sourcing the highest quality products and delivering an unforgettable shopping experience right to your doorstep.
        </p>
    </div>

    {{-- Our Story & Mission Split Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-24 items-center mb-20 lg:mb-32">
        {{-- Left: Image/Graphic Placeholder (Using a beautiful modern aesthetic card) --}}
        <div class="relative rounded-2xl bg-primary-50 p-8 sm:p-12 h-full min-h-[300px] flex items-center justify-center overflow-hidden group">
            <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-primary-100 opacity-50 blur-3xl transition-transform duration-700 group-hover:scale-110"></div>
            <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-48 h-48 rounded-full bg-primary-200 opacity-40 blur-2xl transition-transform duration-700 group-hover:scale-110"></div>

            <div class="relative z-10 text-center">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-white shadow-lg text-primary-600 mb-6">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-2">Driven by Excellence</h3>
                <p class="text-primary-700 font-medium">Est. {{ date('Y') }}</p>
            </div>
        </div>

        {{-- Right: Text Content --}}
        <div class="space-y-8 text-gray-600">
            <div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Our Story</h2>
                <p class="leading-relaxed text-lg">
                    What started as a simple idea has grown into <strong>{{ $store_name }}</strong>, a brand recognized for reliability and style. We noticed a gap in the market for a store that didn't just sell items, but genuinely cared about the customer journey from start to finish. Our foundation is built on listening to our customers and adapting to their needs.
                </p>
            </div>

            <div>
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Our Mission</h2>
                <p class="leading-relaxed text-lg">
                    Our mission is straightforward: to elevate your everyday life by providing premium goods without the premium hassle. We believe that everyone deserves access to high-quality products, transparent pricing, and customer support that treats you like family.
                </p>
            </div>
        </div>
    </div>

    {{-- Core Values Section (Grid) --}}
    <div class="mb-20 lg:mb-32">
        <div class="text-center max-w-3xl mx-auto mb-16">
            <h2 class="text-3xl font-bold text-gray-900 sm:text-4xl">The Pillars of {{ $store_name }}</h2>
            <p class="mt-4 text-lg text-gray-500">The core values that guide everything we do, every single day.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            {{-- Value 1 --}}
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-lg hover:border-primary-100 transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Uncompromising Quality</h3>
                <p class="text-gray-500 leading-relaxed">We meticulously vet every product in our catalog. If it isn't good enough for us, it isn't good enough for you.</p>
            </div>

            {{-- Value 2 --}}
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-lg hover:border-primary-100 transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.514C5.03 10.3 4 10.7 4 11.2V19c0 .4.8 1.1 2 1.5z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Customer First</h3>
                <p class="text-gray-500 leading-relaxed">You are at the center of our universe. We offer hassle-free returns and dedicated support to ensure your total satisfaction.</p>
            </div>

            {{-- Value 3 --}}
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-lg hover:border-primary-100 transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Fast & Reliable</h3>
                <p class="text-gray-500 leading-relaxed">We respect your time. Our streamlined fulfillment process ensures your orders are packed securely and shipped rapidly.</p>
            </div>

            {{-- Value 4 --}}
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 hover:shadow-lg hover:border-primary-100 transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mb-6">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-3">Transparency</h3>
                <p class="text-gray-500 leading-relaxed">No hidden fees, no confusing policies. We conduct our business with absolute honesty and integrity.</p>
            </div>
        </div>
    </div>

    {{-- Call to Action / Contact Info Footer --}}
    <div class="bg-primary-600 rounded-3xl p-8 sm:p-12 lg:p-16 text-center text-white relative overflow-hidden shadow-2xl">
        {{-- Decorative background patterns --}}
        <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full blur-3xl transform translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 w-64 h-64 bg-primary-900 opacity-20 rounded-full blur-3xl transform -translate-x-1/2 translate-y-1/2 pointer-events-none"></div>

        <div class="relative z-10 max-w-2xl mx-auto">
            <h2 class="text-3xl sm:text-4xl font-bold mb-6">Ready to experience the difference?</h2>
            <p class="text-primary-100 text-lg mb-8">
                Join thousands of happy customers who have made {{ $store_name }} their go-to shopping destination.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                {{-- Dynamic Email Link --}}
                <a href="mailto:{{ $store_email }}" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-3.5 border border-transparent text-base font-bold rounded-lg text-primary-700 bg-white hover:bg-gray-50 shadow-md transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Email Support
                </a>

                {{-- Dynamic Phone Link (Only shows if phone is saved in settings) --}}
                @if($store_phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store_phone) }}" class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-3.5 border-2 border-white/20 text-base font-bold rounded-lg text-white hover:bg-white/10 transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    {{ $store_phone }}
                </a>
                @endif
            </div>
        </div>
    </div>

</div>
