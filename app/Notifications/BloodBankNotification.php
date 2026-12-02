<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Base for the in-app (database) notifications of SPEC §5.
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
        return ['database'];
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
