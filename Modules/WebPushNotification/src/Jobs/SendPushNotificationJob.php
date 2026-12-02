<?php

namespace Modules\WebPushNotification\Jobs;

use Throwable;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\Notifications\Models\NotificationLog;
use Modules\WebPushNotification\Services\FirebaseNotificationService;

class SendPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30];
    public int $timeout = 15; // Prevent long-running FCM calls

    protected string $token;
    protected string $device;
    protected string $title;
    protected string $body;
    protected array $data;
    protected ?int $logId;

    public function __construct(
        string $token,
        string $device,
        string $title,
        string $body,
        array $data = [],
        ?int $logId = null
    ) {
        $this->token   = $token;
        $this->device  = $device;
        $this->title   = $title;
        $this->body    = $body;
        $this->data    = $data;
        $this->logId   = $logId;
    }

    public function handle()
    {
        if ($this->logId && NotificationLog::where('id', $this->logId)->where('status', 'sent')->exists()) {
            return;
        }

        try {
            $service = new FirebaseNotificationService();
            $response = $service->sendNotification(
                $this->token,
                $this->device,
                $this->title,
                $this->body,
                $this->data
            );
        } catch (Throwable $e) {

            Log::error("Push notification failed", [
                'log_id' => $this->logId,
                'error'  => $e->getMessage(),
            ]);

            $this->updateLog([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e; // Allow Laravel to retry
        }

        // Delivery has succeeded. Bookkeeping failures must not retry the send.
        $this->updateLog([
            'status' => 'sent',
            'error_message' => null,
        ]);

        try {
            Log::info('Push notification sent', [
                'log_id' => $this->logId,
                'response' => $response,
            ]);
        } catch (Throwable) {
            // A logging outage must not resend a delivered notification.
        }
    }

    /**
     * Handle failed job (after retries).
     */
    public function failed(Throwable $exception)
    {
        $this->updateLog([
            'status' => 'failed_permanently',
            'error_message' => $exception->getMessage(),
        ]);
    }

    private function updateLog(array $attributes): void
    {
        if (!$this->logId) {
            return;
        }

        try {
            NotificationLog::where('id', $this->logId)->update($attributes);
        } catch (Throwable $e) {
            try {
                Log::error('Push notification status could not be saved', [
                    'log_id' => $this->logId,
                    'status' => $attributes['status'],
                    'error' => $e->getMessage(),
                ]);
            } catch (Throwable) {
                // Preserve the delivery result even if the logger also fails.
            }
        }
    }
}
