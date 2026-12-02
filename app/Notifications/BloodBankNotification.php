<?php

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use App\Services\TelegramService;
use Illuminate\Notifications\Notification;

/**
 * Base for the notifications of SPEC §5: in the app (database) and, for
 * users who linked Telegram, also in Telegram (SPEC §12).
 *
 * Only a translation key and its parameters are stored, so the text is
 * translated when it is shown, in the reader's language.
 */
abstract class BloodBankNotification extends Notification
{
    /**
     * Translation key in lang/{locale}/notifications.php.
     */
    abstract protected function messageKey(): string;

    /**
     * @return array<string, string|int>
     */
    abstract protected function messageParams(): array;

    /**
     * Page the notification links to, or null.
     */
    abstract protected function url(): ?string;

    /**
     * Bootstrap Icons name shown next to the message.
     */
    abstract protected function icon(): string;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (filled($notifiable->telegram_chat_id ?? null) && app(TelegramService::class)->isConfigured()) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    /**
     * The Telegram message: the same text in the user's language, with a link.
     */
    public function toTelegram(object $notifiable): string
    {
        $params = array_map(fn (string|int $value) => e((string) $value), $this->messageParams());
        $text = __($this->messageKey(), $params, $notifiable->locale ?? null);
        $url = $this->url();

        return $url ? $text."\n".$url : $text;
    }

    /**
     * @return array{key: string, params: array<string, string|int>, url: string|null, icon: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'key' => $this->messageKey(),
            'params' => $this->messageParams(),
            'url' => $this->url(),
            'icon' => $this->icon(),
        ];
    }
}
