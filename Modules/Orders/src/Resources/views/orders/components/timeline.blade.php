@if($mode === 'view' && !empty($order_id))
@php
    $timelineEntries = collect();
    $recordedHistory = collect($status_history ?? []);
    $historyIsIncomplete = $recordedHistory->isEmpty() || $recordedHistory->first()['old_status'] !== null;
    if (!empty($created_at)) {
        $timelineEntries->push([
            'title' => 'Order Created', 'time' => $created_at,
            'icon' => 'fa-plus', 'color' => '#2563EB', 'description' => null, 'priority' => 0,
        ]);
    }

    foreach ($recordedHistory as $history) {
        $statusInfo = fn_get_order_status($history['new_status'], 'O');
        $timelineEntries->push([
            'title' => $statusInfo->name ?? $history['status_name'],
            'time' => $history['created_at'],
            'icon' => $history['new_status'] === 'C' ? 'fa-times' : 'fa-check-circle',
            'priority' => $history['new_status'] === 'C' ? 20 : 10,
            'color' => $statusInfo->color ?? '#6B7280',
            'description' => $history['reason'],
        ]);
    }
    foreach ($refunds ?? [] as $refund) {
        foreach ($refund->histories as $history) {
            $timelineEntries->push([
                'title' => 'Refund ' . $refund->refund_number . ' — ' . ucfirst($history->new_status),
                'priority' => 30,
                'time' => $history->created_at, 'icon' => 'fa-undo', 'color' => '#D97706',
                'description' => fn_format_currency_amount((float) ($history->after['refund_amount'] ?? 0), $refund->payment?->currency ?? $currency ?? 'USD')
                    . ' · ' . ($history->actor?->name ?? 'System / customer cancellation'),
            ]);
        }
    }

    foreach ($transactions ?? [] as $transaction) {
        if (($transaction['type'] ?? '') === 'order_cancelled') {
            if ($recordedHistory->contains('new_status', 'C')) continue;
            $timelineEntries->push([
                'title' => 'Order Cancelled', 'priority' => 20,
                'time' => $cancelled_at ?? $transaction['created_at'] ?? null,
                'icon' => 'fa-times', 'color' => '#DC2626',
                'description' => $cancellation_reason ?? $transaction['notes'] ?? null,
            ]);
            continue;
        }
        if (!empty($transaction['metadata']['refund_id'])) continue;
        if (($transaction['status'] ?? '') !== 'completed' || !in_array($transaction['type'] ?? '', ['payment', 'refund'], true)) {
            continue;
        }
        $isRefund = $transaction['type'] === 'refund';
        $timelineEntries->push([
            'title' => $isRefund ? 'Refund Completed' : 'Payment Received',
            'priority' => $isRefund ? 30 : 10,
            'time' => $transaction['processed_at'] ?? $transaction['created_at'] ?? null,
            'icon' => $isRefund ? 'fa-undo' : 'fa-credit-card',
            'color' => $isRefund ? '#D97706' : '#16A34A',
            'description' => fn_convert_currency($transaction['amount'], $transaction['currency'] ?? $currency ?? 'USD'),
        ]);
    }

    // Use recorded event times. Put undated events last, without inventing a date.
    // At equal timestamps, creation precedes payment/status, cancellation, then refunds.
    $timelineEntries = $timelineEntries->sort(function ($left, $right) {
        $sortKey = fn ($entry) => [
            !empty($entry['time']) ? (float) \Carbon\Carbon::parse($entry['time'])->format('U.u') : INF,
            $entry['priority'] ?? 10,
        ];

        return $sortKey($left) <=> $sortKey($right);
    })->values();

@endphp
<div class="bg-white rounded-lg shadow-sm p-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
        <i class="fas fa-history mr-2 text-primary-100"></i>Order Timeline
    </h3>
    <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3">
        <p class="text-sm font-semibold text-gray-900">Current status: {{ $formatted_status ?? $status ?? 'Unknown' }}</p>
        @if($historyIsIncomplete)
        <p class="text-xs text-gray-600 mt-1">Earlier status changes were not recorded. The timeline shows available events.</p>
        @endif
    </div>
    <div class="relative">
        <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>
        <div class="space-y-4">
            @foreach($timelineEntries as $entry)
            <div class="relative flex items-start">
                <div class="absolute left-0 w-8 h-8 rounded-full flex items-center justify-center z-10"
                    style="background-color: {{ $entry['color'] }};">
                    <i class="fas {{ $entry['icon'] }} text-white text-xs"></i>
                </div>
                <div class="ml-12">
                    <p class="text-sm font-semibold text-gray-900">{{ $entry['title'] }}</p>
                    @if(!empty($entry['description']))
                    <p class="text-xs text-gray-600 mt-1">{{ $entry['description'] }}</p>
                    @endif
                    @if($entry['time'])
                    <p class="text-xs text-gray-500 mt-1">{{ \Carbon\Carbon::parse($entry['time'])->format('M d, Y h:i A') }}</p>
                    @else
                    <p class="text-xs text-gray-400 mt-1">Time not recorded.</p>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif
