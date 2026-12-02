<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Receives the bot's messages by long polling (SPEC §12), so no public URL is
 * needed on Laragon. The id of the last handled update is kept in the cache,
 * so a restart never answers a message twice. Stop it with Ctrl+C.
 */
class TelegramPoll extends Command
{
    public const OFFSET_KEY = 'telegram:poll-offset';

    protected $signature = 'telegram:poll
        {--once : Fetch and handle one batch of updates, then stop}
        {--timeout=25 : Seconds Telegram may wait for a new message}';

    protected $description = 'Answer Telegram bot messages (long polling)';

    private bool $running = true;

    public function handle(TelegramService $telegram, TelegramBotService $bot): int
    {
        if (! $telegram->isConfigured()) {
            $this->error(__('telegram.poll.not_configured'));

            return self::FAILURE;
        }

        // Ctrl+C finishes the current batch first (where the OS supports signals; on
        // Windows the process just ends, which is also safe: the offset is saved per update).
        if (defined('SIGINT')) {
            $this->trap([SIGINT, SIGTERM], function (): void {
                $this->running = false;
            });
        }

        $once = (bool) $this->option('once');
        $timeout = $once ? 0 : max(0, (int) $this->option('timeout'));

        if (! $once) {
            $this->info(__('telegram.poll.started'));
        }

        do {
            try {
                $updates = $telegram->getUpdates(Cache::get(self::OFFSET_KEY), $timeout);
            } catch (ConnectionException|RequestException $exception) {
                $this->warn(__('telegram.poll.error', ['message' => $exception->getMessage()]));
                if ($once) {
                    return self::FAILURE;
                }
                sleep(5);

                continue;
            }

            foreach ($updates as $update) {
                // Saved before handling, so a message that makes the bot crash is skipped next time.
                Cache::forever(self::OFFSET_KEY, (int) $update['update_id'] + 1);

                try {
                    $bot->handleUpdate($update);
                } catch (Throwable $exception) {
                    // Log it and keep the bot running for the other users.
                    report($exception);
                }
            }

            if ($updates !== []) {
                $this->line(now()->format('H:i:s').' '.__('telegram.poll.handled', ['count' => count($updates)]));
            }
        } while ($this->running && ! $once);

        if (! $once) {
            $this->info(__('telegram.poll.stopped'));
        }

        return self::SUCCESS;
    }
}
