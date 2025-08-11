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

class ConsumeRabbitMQMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $message;

    public function __construct(array $message)
    {
        $this->message = $message;
    }

    public function handle()
    {
        $correlationId = $this->message['correlation_id'] ?? null;

        Log::info('Service B - Processing message', ['correlation_id' => $correlationId]);

        // messages_processed_total sayacını artır (manuel sayaç)
        $count = Cache::get('messages_processed_total', 0);

        $count++;
        // 1 saat geçerli olacak şekilde cache'e koy
        Cache::put('messages_processed_total', $count, 3600);


        // Aktif correlation_id'leri associative array olarak çek
        $activeIds = Cache::get('active_correlation_ids', []);

        if ($correlationId) {
            // Correlation ID ile current timestamp'ı kaydet
            $activeIds[$correlationId] = now()->timestamp;
        }

        // 1 saatten eski correlationId’leri temizle
        $expiration = now()->subHour()->timestamp;
        foreach ($activeIds as $id => $timestamp) {
            if ($timestamp < $expiration) {
                unset($activeIds[$id]);
            }
        }

        // Güncellenmiş array'i cache'e tekrar yaz (1 saat süreli)
        Cache::put('active_correlation_ids', $activeIds, 3600);

        // İşlem bittiğinde /api/metrics endpoint'ine GET isteği at
        $metricsUrl = 'http://127.0.0.1:8000/api/metrics'; // Ortamına göre değiştir

        try {
            $response = Http::withHeaders([
                'correlation_id' => $correlationId,
            ])->get($metricsUrl);

            Log::info('Called /api/metrics endpoint', [
                'correlation_id' => $correlationId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to call /api/metrics endpoint', [
                'correlation_id' => $correlationId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
