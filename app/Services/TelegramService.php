<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The Telegram Bot API over Laravel's HTTP client (SPEC §12), no bot package.
 * Only the two methods the bot needs: sendMessage and getUpdates.
 */
class TelegramService
{
    /**
     * Is a bot token set in .env (TELEGRAM_BOT_TOKEN)?
     */
    public function isConfigured(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    /**
     * Send a message (HTML formatting) to a chat. Failures are logged and
     * return false, so a Telegram problem never breaks a web request.
     */
    public function sendMessage(string|int $chatId, string $text): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $response = $this->client(10)->post('sendMessage', [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('Telegram sendMessage failed: '.$exception->getMessage());

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Telegram sendMessage failed', ['status' => $response->status(), 'body' => $response->json('description')]);
        }

        return $response->successful();
    }

    /**
     * Long polling: wait up to $timeout seconds for new updates after $offset.
     *
     * @return list<array<string, mixed>>
     *
     * @throws ConnectionException
     */
    public function getUpdates(?int $offset, int $timeout = 25): array
    {
        $response = $this->client($timeout + 10)->get('getUpdates', array_filter([
            'offset' => $offset,
            'timeout' => $timeout,
            'allowed_updates' => json_encode(['message']),
        ], fn ($value) => $value !== null));

        $response->throw();

        return $response->json('result', []);
    }

    private function client(int $timeout): PendingRequest
    {
        $base = rtrim((string) config('services.telegram.api_url'), '/');

        return Http::baseUrl($base.'/bot'.config('services.telegram.bot_token').'/')
            ->acceptJson()
            ->timeout($timeout);
    }
}
