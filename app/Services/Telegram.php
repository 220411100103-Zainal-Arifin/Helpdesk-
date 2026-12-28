<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class Telegram
{
    public function send(string $text): void
    {
        $url = config('telegram.discord');

        if (! $url) {
            return;
        }

        try {
            // allowed_mentions kosong: isi tiket tidak bisa memicu @everyone
            $response = Http::timeout(5)->post($url, [
                'content' => $text,
                'allowed_mentions' => ['parse' => []],
            ]);

            if ($response->failed()) {
                Log::warning('Discord menolak pesan', ['status' => $response->status()]);
            }
        } catch (Throwable) {
            Log::warning('Discord tidak dapat dihubungi');
        }
    }
}