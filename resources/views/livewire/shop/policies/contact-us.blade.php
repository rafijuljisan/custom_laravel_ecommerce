<div class="cv-page max-w-[1240px] mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 font-sans">

    {{-- Header Section --}}
    <div class="text-center max-w-3xl mx-auto mb-16">
        <h1 class="text-4xl font-extrabold text-gray-900 tracking-tight sm:text-5xl">
            Let's Start a Conversation
        </h1>
        <p class="mt-4 text-lg text-gray-500">
            Have questions about your order or our products? The <strong>{{ $store_name }}</strong> team is here to help. Reach out to us using the details below or send us a quick message.
        </p>
    </div>

    {{-- Main Grid Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-start">

        {{-- Left Column: Contact Information --}}
        <div class="space-y-10">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-8">Contact Information</h2>
                <div class="space-y-8">

                    @if($store_address)
                    <div class="flex items-start group">
                        <div class="flex-shrink-0 w-12 h-12 flex items-center justify-center rounded-xl bg-primary-50 text-primary-600 transition-colors duration-300 group-hover:bg-primary-100 group-hover:text-primary-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div class="ml-6">
                            <h3 class="text-lg font-semibold text-gray-900">Headquarters</h3>
                            <p class="mt-2 text-base text-gray-600 leading-relaxed">{{ $store_address }}</p>
                        </div>
                    </div>
                    @endif

                    <div class="flex items-start group">
                        <div class="flex-shrink-0 w-12 h-12 flex items-center justify-center rounded-xl bg-primary-50 text-primary-600 transition-colors duration-300 group-hover:bg-primary-100 group-hover:text-primary-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="ml-6">
                            <h3 class="text-lg font-semibold text-gray-900">Email Support</h3>
                            <p class="mt-2 text-base text-gray-600">Our team aims to respond within 24 hours.</p>
                            <p class="mt-1"><a href="mailto:{{ $store_email }}" class="text-primary-600 hover:text-primary-700 font-medium transition">{{ $store_email }}</a></p>
                        </div>
                    </div>

                    @if($store_phone)
                    <div class="flex items-start group">
                        <div class="flex-shrink-0 w-12 h-12 flex items-center justify-center rounded-xl bg-primary-50 text-primary-600 transition-colors duration-300 group-hover:bg-primary-100 group-hover:text-primary-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        </div>
                        <div class="ml-6">
                            <h3 class="text-lg font-semibold text-gray-900">Call Us</h3>
                            <p class="mt-2 text-base text-gray-600">Available Mon-Fri, 9am to 6pm.</p>
                            <p class="mt-1"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $store_phone) }}" class="text-primary-600 hover:text-primary-700 font-medium transition">{{ $store_phone }}</a></p>
                        </div>
                    </div>
                    @endif

                </div>
            </div>

            {{-- Dynamic Social Links --}}
            @if($facebook || $whatsapp || $instagram)
            <div class="pt-8 border-t border-gray-100">
                <h3 class="text-lg font-semibold text-gray-900 mb-5">Connect With Us</h3>
                <div class="flex items-center space-x-5">
                    @if($facebook)
                        <a href="{{ $facebook }}" target="_blank" class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-primary-600 hover:text-white transition-all duration-300 shadow-sm hover:shadow-md">
                            <span class="sr-only">Facebook</span>
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd"/></svg>
                        </a>
                    @endif
                    @if($instagram)
                        <a href="{{ $instagram }}" target="_blank" class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-pink-600 hover:text-white transition-all duration-300 shadow-sm hover:shadow-md">
                            <span class="sr-only">Instagram</span>
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd"/></svg>
                        </a>
                    @endif
                    @if($whatsapp)
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $whatsapp) }}" target="_blank" class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-green-500 hover:text-white transition-all duration-300 shadow-sm hover:shadow-md">
                            <span class="sr-only">WhatsApp</span>
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12.031 2c-5.514 0-10 4.486-10 10 0 1.763.456 3.468 1.325 4.97L2 22l5.163-1.332a9.96 9.96 0 004.868 1.258h.004c5.514 0 10-4.486 10-10s-4.486-10-10-10zm0 18.318h-.003a8.288 8.288 0 01-4.225-1.16l-.303-.18-3.14.808.825-3.06-.197-.313a8.312 8.312 0 01-1.272-4.412c0-4.582 3.73-8.313 8.315-8.313 2.222 0 4.31.865 5.88 2.435A8.28 8.28 0 0120.346 12c0 4.582-3.73 8.318-8.315 8.318zm4.568-6.223c-.25-.125-1.482-.732-1.713-.815-.23-.083-.398-.125-.566.125-.167.25-.648.815-.795.982-.148.167-.297.188-.547.063-.25-.125-1.057-.39-2.014-1.247-.745-.668-1.248-1.492-1.396-1.742-.148-.25-.016-.385.11-.51.112-.112.25-.292.374-.438.125-.146.167-.25.25-.417.083-.167.042-.313-.02-.438-.063-.125-.566-1.365-.775-1.87-.204-.492-.41-.425-.566-.433-.148-.007-.316-.008-.484-.008-.167 0-.44.063-.67.313-.23.25-.878.858-.878 2.093 0 1.235.9 2.43 1.025 2.597.125.167 1.77 2.702 4.286 3.788 2.516 1.086 2.516.724 2.974.682.458-.042 1.482-.605 1.692-1.19.21-.584.21-1.084.148-1.19-.062-.104-.23-.167-.48-.292z" clip-rule="evenodd"/></svg>
                        </a>
                    @endif
                </div>
            </div>
            @endif
        </div>

        {{-- Right Column: Contact Form --}}
        <div class="bg-white p-8 sm:p-10 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 relative overflow-hidden">
            {{-- Decorative Background Blob --}}
            <div class="absolute top-0 right-0 -mr-16 -mt-16 w-32 h-32 rounded-full bg-primary-50 opacity-50 blur-2xl pointer-events-none"></div>

            <h3 class="text-2xl font-bold text-gray-900 mb-6 relative z-10">Send us a message</h3>

            <form action="#" method="POST" class="space-y-6 relative z-10">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="first_name" class="block text-sm font-semibold text-gray-700 mb-1.5">First Name</label>
                        <input type="text" id="first_name" name="first_name" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 bg-gray-50 focus:bg-white transition-colors text-sm py-3 px-4">
                    </div>
                    <div>
                        <label for="last_name" class="block text-sm font-semibold text-gray-700 mb-1.5">Last Name</label>
                        <input type="text" id="last_name" name="last_name" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 bg-gray-50 focus:bg-white transition-colors text-sm py-3 px-4">
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">Email Address</label>
                    <input type="email" id="email" name="email" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 bg-gray-50 focus:bg-white transition-colors text-sm py-3 px-4" placeholder="you@example.com">
                </div>

                <div>
                    <label for="subject" class="block text-sm font-semibold text-gray-700 mb-1.5">Subject</label>
                    <input type="text" id="subject" name="subject" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 bg-gray-50 focus:bg-white transition-colors text-sm py-3 px-4" placeholder="How can we help?">
                </div>

                <div>
                    <label for="message" class="block text-sm font-semibold text-gray-700 mb-1.5">Message</label>
                    <textarea id="message" name="message" rows="5" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 bg-gray-50 focus:bg-white transition-colors text-sm py-3 px-4" placeholder="Write your message here..."></textarea>
                </div>

                <button type="button" class="w-full bg-primary-600 text-white py-3.5 px-4 rounded-lg font-bold shadow-md shadow-primary-500/30 hover:bg-primary-700 hover:shadow-lg hover:shadow-primary-500/40 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-all duration-300 transform hover:-translate-y-0.5">
                    Send Message
                </button>
            </form>
        </div>

    </div>
    @if($google_map_embed)
    <div class="mt-16 lg:mt-24">
        <h2 class="text-2xl font-bold text-gray-900 mb-8 text-center">Find Us Here</h2>
        <div class="w-full h-[400px] rounded-3xl overflow-hidden shadow-lg border border-gray-100 bg-gray-50 relative group">

            {{-- We render the raw iframe HTML here --}}
            <div class="w-full h-full [&>iframe]:w-full [&>iframe]:h-full [&>iframe]:border-0 grayscale group-hover:grayscale-0 transition-all duration-700">
                {!! $google_map_embed !!}
            </div>

        </div>
    </div>
    @endif
</div>
