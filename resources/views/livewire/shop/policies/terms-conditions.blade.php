<div class="cv-page max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">{{ $title }}</h1>

    <div class="prose max-w-none text-gray-600 space-y-6">
        <p>Welcome to <strong>{{ $store_name }}</strong>!</p>
        <p>These terms and conditions outline the rules and regulations for the use of our website and services.</p>

        <h2>1. Acceptance of Terms</h2>
        <p>By accessing this website, we assume you accept these terms and conditions. Do not continue to use <strong>{{ $store_name }}</strong> if you do not agree to take all of the terms and conditions stated on this page.</p>

        <h2>2. License and Intellectual Property</h2>
        <p>Unless otherwise stated, <strong>{{ $store_name }}</strong> and/or its licensors own the intellectual property rights for all material on this site. All intellectual property rights are reserved. You may access this from our site for your own personal use subjected to restrictions set in these terms and conditions.</p>

        <h2>3. User Accounts</h2>
        <p>When you create an account with us, you must provide us with information that is accurate, complete, and current at all times. Failure to do so constitutes a breach of the Terms, which may result in immediate termination of your account on our Service.</p>

        <h2>4. Modifications to the Service and Prices</h2>
        <p>Prices for our products are subject to change without notice. We reserve the right at any time to modify or discontinue the Service (or any part or content thereof) without notice at any time.</p>

        <h2>5. Contact Information</h2>
        <p>Questions about the Terms of Service should be sent to us at:</p>
        <ul class="list-disc pl-5 mt-2 space-y-1">
            <li><strong>Email:</strong> <a href="mailto:{{ $store_email }}" class="text-primary-600 hover:underline">{{ $store_email }}</a></li>
            @if($store_phone)
                <li><strong>Phone:</strong> {{ $store_phone }}</li>
            @endif
            @if($store_address)
                <li><strong>Address:</strong> {{ $store_address }}</li>
            @endif
        </ul>
    </div>
</div>
