<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class TicketClassifier
{
    // null jika layanan mati atau model tidak yakin; form tetap bisa dipakai
    public function suggest(string $text): ?array
    {
        try {
            $response = Http::timeout(2)->post(config('classifier.url').'/predict', ['text' => $text]);
        } catch (Throwable) {
            return null;
        }

        if ($response->failed() || $response->json('confidence') < config('classifier.min_confidence')) {
            return null;
        }

        return $response->json();
    }
}
