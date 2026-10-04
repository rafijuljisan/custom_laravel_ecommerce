<div class="cv-page max-w-4xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">{{ $title }}</h1>

    <div class="prose max-w-none text-gray-600 space-y-6">
        <p>Welcome to <strong>{{ $store_name }}</strong>. Below are the terms and conditions that constitute our Shipping Policy.</p>

        <h2>1. Domestic Shipping Processing Time</h2>
        <p>All orders are processed within 1-3 business days. Orders are not shipped or delivered on weekends or holidays.</p>
        <p>If we are experiencing a high volume of orders, shipments may be delayed by a few days. Please allow additional days in transit for delivery. If there will be a significant delay in shipment of your order, we will contact you via email.</p>

        <h2>2. Shipping Rates & Delivery Estimates</h2>
        <p>Shipping charges for your order will be calculated and displayed at checkout. Delivery delays can occasionally occur.</p>

        <h2>3. Shipment Confirmation & Order Tracking</h2>
        <p>You will receive a Shipment Confirmation email once your order has shipped containing your tracking number(s). The tracking number will be active within 24 hours.</p>

        <h2>4. Damages</h2>
        <p><strong>{{ $store_name }}</strong> is not liable for any products damaged or lost during shipping. If you received your order damaged, please contact the shipment carrier to file a claim. Please save all packaging materials and damaged goods before filing a claim.</p>

        <h2>5. Contact Us</h2>
        <p>If you have any further questions about our shipping policy, please reach out to our support team:</p>
        <ul class="list-disc pl-5 mt-2 space-y-1">
            <li><strong>Email:</strong> <a href="mailto:{{ $store_email }}" class="text-primary-600 hover:underline">{{ $store_email }}</a></li>
            @if($store_phone)
                <li><strong>Phone:</strong> {{ $store_phone }}</li>
            @endif
        </ul>
    </div>
</div>
