<?php

namespace App\Notifications\Channels;

use App\Notifications\BloodBankNotification;
use App\Services\TelegramService;
use Illuminate\Notifications\Notification;

/**
 * Notification channel that sends a notification to the user's linked
 * Telegram chat (SPEC §12). BloodBankNotification::via() only adds it for
 * users with a telegram_chat_id.
 */
class TelegramChannel
{
    public function __construct(private TelegramService $telegram) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable->telegram_chat_id ?? null;

        if ($chatId === null || ! $notification instanceof BloodBankNotification) {
            return;
        }

        $this->telegram->sendMessage($chatId, $notification->toTelegram($notifiable));
    }
}
