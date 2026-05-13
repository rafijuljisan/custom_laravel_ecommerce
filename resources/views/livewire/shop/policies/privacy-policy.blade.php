<div class="max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">{{ $title }}</h1>

    <div class="prose max-w-none text-gray-600 space-y-6">
        <p>Welcome to <strong>{{ $store_name }}</strong>. We value your privacy...</p>

        <h2>1. Information We Collect</h2>
        <p>When you purchase from <strong>{{ $store_name }}</strong>, we collect...</p>

        <h2>2. Contact Us</h2>
        <p>If you have any questions about this Privacy Policy, please contact us:</p>
        <ul class="list-disc pl-5 mt-2 space-y-1">
            <li><strong>Email:</strong> <a href="mailto:{{ $store_email }}" class="text-primary-600">{{ $store_email }}</a></li>
            @if($store_phone)
                <li><strong>Phone:</strong> {{ $store_phone }}</li>
            @endif
            @if($store_address)
                <li><strong>Address:</strong> {{ $store_address }}</li>
            @endif
        </ul>
    </div>
</div>
