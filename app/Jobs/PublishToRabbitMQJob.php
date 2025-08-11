<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class PublishToRabbitMQJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $message;

    public function __construct(array $message)
    {
        $this->message = $message;
    }

    public function handle()
    {
        Log::info("Publishing message to RabbitMQ (JOB)", ['correlation_id' => $this->message['correlation_id']]);

        // messages_processed_total sayacını artır (manuel sayaç)
        $count = Cache::get('messages_processed_total', 0);

        $count++;
        // 1 saat geçerli olacak şekilde cache'e koy
        Cache::put('messages_processed_total', $count, 3600);

        // Son olarak Service B'nin /consume endpoint'ine HTTP POST isteği at
        $serviceBConsumeUrl = 'http://127.0.0.1:8000/api/consume';  // Burayı kendi ortamına göre değiştir

        try {
            $response = Http::withHeaders([
                'correlation_id' => $this->message['correlation_id'],
            ])->post($serviceBConsumeUrl, $this->message['payload']);
        } catch (\Exception $e) {
            Log::error("Failed to call Service B /api/consume endpoint", [
                'correlation_id' => $this->message['correlation_id'],
                'error' => $e->getMessage(),
            ]);
        }
    }
}
