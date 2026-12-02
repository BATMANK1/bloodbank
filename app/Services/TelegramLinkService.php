<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Links a Telegram chat to a user account (SPEC §12): the profile page shows
 * a one-time code (kept in the cache for 10 minutes), the user sends
 * "/link CODE" to the bot, and we save the chat id on the user.
 */
class TelegramLinkService
{
    public const CODE_MINUTES = 10;

    /**
     * A new one-time code for the user. An older unused code stops working.
     */
    public function createCode(User $user): string
    {
        $previous = Cache::pull($this->userKey($user));
        if ($previous !== null) {
            Cache::forget($this->codeKey($previous));
        }

        $code = Str::upper(Str::random(8));
        Cache::put($this->codeKey($code), $user->id, now()->addMinutes(self::CODE_MINUTES));
        Cache::put($this->userKey($user), $code, now()->addMinutes(self::CODE_MINUTES));

        return $code;
    }

    /**
     * Use a code: link the chat to its user and return the user, or null when
     * the code is unknown, expired, or belongs to a deactivated account.
     * A chat linked to another account before is moved to this one.
     */
    public function link(string $code, string $chatId): ?User
    {
        $code = Str::upper(trim($code));
        $userId = Cache::pull($this->codeKey($code));
        $user = $userId ? User::where('is_active', true)->find($userId) : null;

        if ($user === null) {
            return null;
        }

        Cache::forget($this->userKey($user));

        User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null]);
        $user->forceFill(['telegram_chat_id' => $chatId])->save();

        return $user;
    }

    public function unlink(User $user): void
    {
        $user->forceFill(['telegram_chat_id' => null])->save();
    }

    /**
     * The active user linked to a chat, or null.
     */
    public function userForChat(string $chatId): ?User
    {
        return User::where('telegram_chat_id', $chatId)->where('is_active', true)->first();
    }

    private function codeKey(string $code): string
    {
        return 'telegram-link:code:'.$code;
    }

    private function userKey(User $user): string
    {
        return 'telegram-link:user:'.$user->id;
    }
}
