<?php

namespace Modules\Orders\Observers;

use Illuminate\Support\Facades\Auth;
use Modules\Orders\Models\Order;

class OrderStatusHistoryObserver
{
    public function created(Order $order): void
    {
        $this->record($order, null);
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('status')) {
            $this->record($order, $order->getRawOriginal('status'));
        }
    }

    private function record(Order $order, ?string $oldStatus): void
    {
        $actor = $order->statusHistoryActor ?? Auth::user() ?? Auth::guard('admin')->user()
            ?? Auth::guard('customer')->user();

        $order->statusHistories()->create([
            'old_status' => $oldStatus,
            'new_status' => $order->status,
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            'reason' => $order->status === Order::STATUS_CANCELLED ? $order->cancellation_reason : null,
            'created_at' => $oldStatus === null ? $order->created_at : now(),
        ]);
        $order->unsetRelation('statusHistories');
        $order->statusHistoryActor = null;
    }
}
