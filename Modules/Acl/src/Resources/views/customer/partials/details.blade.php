<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="customer-info-card" aria-labelledby="customer-contact-heading">
        <h3 id="customer-contact-heading"><i class="far fa-user mr-2" aria-hidden="true"></i> Basic information</h3>
        <dl>
            <div><dt>Name</dt><dd>{{ $customer->name }}</dd></div>
            <div><dt>Email</dt><dd>@if($customer->email)<a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>@else Not provided @endif</dd></div>
            <div><dt>Phone</dt><dd>@if($customer->phone)<a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>@else Not provided @endif</dd></div>
            <div><dt>Account status</dt><dd><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $customer->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $customer->status ? 'Active' : 'Inactive' }}</span></dd></div>
            <div><dt>Registered</dt><dd>{{ $customer->created_at?->format('d M Y, h:i A') ?? 'Not recorded' }}</dd></div>
        </dl>
    </section>
    <section class="customer-info-card" aria-labelledby="customer-preferences-heading">
        <h3 id="customer-preferences-heading"><i class="fas fa-sliders-h mr-2" aria-hidden="true"></i> Checkout preferences</h3>
        <dl>
            <div><dt>Fulfillment</dt><dd>{{ $customer->guest_method ?: 'Not selected' }}</dd></div>
            <div><dt>Number of guests</dt><dd>{{ $customer->number_of_guests ?: 'Not specified' }}</dd></div>
            <div><dt>Preferred delivery</dt><dd>{{ $customer->preferred_delivery_date?->format('d M Y, h:i A') ?? 'Not selected' }}</dd></div>
        </dl>
    </section>
</div>
