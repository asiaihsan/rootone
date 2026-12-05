<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

// Sends one webhook. It runs in the background (the queue), so publishing stays fast
// even when the receiving server is slow or down.
class SendWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 3; // 1 try + 2 retries

    public array $backoff = [10, 60]; // wait 10 seconds before the 2nd try, 60 before the 3rd

    // If the webhook was deleted in the meantime, just drop the job.
    public bool $deleteWhenMissingModels = true;

    public function __construct(public WebhookDelivery $delivery) {}

    public function handle(): void
    {
        $delivery = $this->delivery;
        $webhook = $delivery->webhook;

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Rootone-Webhooks',
                    'X-Rootone-Event' => $delivery->event,
                    'X-Rootone-Delivery' => (string) $delivery->id,
                    'X-Rootone-Signature' => $webhook->sign($delivery->payload),
                ])
                ->withBody($delivery->payload, 'application/json')
                ->post($webhook->url);

            $status = $response->status();
            $error = $response->successful() ? null : "The server answered with status $status.";
        } catch (ConnectionException $exception) {
            $status = null;
            $error = 'Could not connect: '.$exception->getMessage();
        }

        $delivery->update([
            'attempts' => $this->attempts(),
            'status' => $error ? 'retrying' : 'success',
            'response_status' => $status,
            'error' => $error ? substr($error, 0, 255) : null,
        ]);

        if ($error) {
            Log::warning("Webhook {$webhook->id} failed (try {$this->attempts()} of {$this->tries}): $error");

            throw new RuntimeException($error); // tells the queue to try again later
        }

        Log::info("Webhook {$webhook->id} delivered for version {$delivery->version_number}.");
    }

    // Laravel calls this after the last try failed.
    public function failed(?Throwable $exception): void
    {
        $this->delivery->update(['status' => 'failed']);

        Log::error("Webhook {$this->delivery->webhook_id} gave up after {$this->tries} tries.");
    }
}
