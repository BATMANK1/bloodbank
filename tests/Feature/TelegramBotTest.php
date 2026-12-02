<?php

namespace Tests\Feature;

use App\Console\Commands\TelegramPoll;
use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Models\Appointment;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use App\Notifications\AppointmentConfirmed;
use App\Services\TelegramBotService;
use App\Services\TelegramLinkService;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The Telegram bot (SPEC §12): linking, commands per role, permission
 * refusals, notifications through the Telegram channel, polling and reminders.
 * Telegram itself is replaced by Http::fake.
 */
class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    private const CHAT = '555001';

    /** @var list<array<string, mixed>> What the fake getUpdates returns. */
    private array $updates = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);

        config(['services.telegram.bot_token' => 'test-token']);
        Http::fake(fn (Request $request) => Http::response([
            'ok' => true,
            'result' => str_contains($request->url(), '/getUpdates') ? $this->updates : [],
        ]));
    }

    private function donor(array $attributes = []): User
    {
        $user = $this->userWithRole('donor', $attributes);
        Donor::factory()->for($user)->withBloodType('O+')->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);

        return $user;
    }

    private function linked(User $user, string $chatId = self::CHAT): User
    {
        $user->forceFill(['telegram_chat_id' => $chatId])->save();

        return $user;
    }

    private function send(string $text, string $chatId = self::CHAT, ?string $language = null): string
    {
        return app(TelegramBotService::class)->reply($chatId, $text, $language);
    }

    public function test_a_user_links_and_unlinks_a_chat_with_a_one_time_code(): void
    {
        $user = $this->donor();

        $this->actingAs($user)->post(route('telegram.link'))->assertRedirect(route('profile.edit'))->assertSessionHas('telegramCode');
        $code = session('telegramCode');

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('/link '.$code);

        $this->assertStringContainsString(__('telegram.link_first'), $this->send('/eligibility'));
        $this->assertStringContainsString(__('telegram.link_invalid'), $this->send('/link WRONG123'));
        $this->assertStringContainsString('✅', $this->send('/link '.strtolower($code)));
        $this->assertSame(self::CHAT, $user->fresh()->telegram_chat_id);

        // The code works once only.
        $this->assertStringContainsString(__('telegram.link_invalid'), $this->send('/link '.$code, '999'));

        $this->assertSame(__('telegram.unlinked'), $this->send('/unlink'));
        $this->assertNull($user->fresh()->telegram_chat_id);
    }

    public function test_the_profile_page_can_disconnect_telegram(): void
    {
        $user = $this->linked($this->donor());

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee(__('telegram.profile.linked'));
        $this->actingAs($user)->delete(route('telegram.unlink'))->assertRedirect(route('profile.edit'));

        $this->assertNull($user->fresh()->telegram_chat_id);
    }

    public function test_link_codes_expire_after_ten_minutes(): void
    {
        $code = app(TelegramLinkService::class)->createCode($this->donor());

        $this->travel(11)->minutes();

        $this->assertStringContainsString(__('telegram.link_invalid'), $this->send('/link '.$code));
    }

    public function test_a_guest_cannot_create_a_link_code(): void
    {
        $this->post(route('telegram.link'))->assertRedirect(route('login'));
    }

    public function test_a_donor_checks_eligibility_books_and_cancels(): void
    {
        $user = $this->linked($this->donor());

        $this->assertStringContainsString(__('telegram.eligible'), $this->send('/eligibility'));

        $when = now()->addDays(3)->setTime(10, 0);
        $reply = $this->send('/book 0 '.$when->format('Y-m-d H:i'));
        $this->assertStringContainsString('✅', $reply);

        $appointment = Appointment::sole();
        $this->assertTrue($appointment->donor->user->is($user));
        $this->assertStringContainsString('#'.$appointment->id, $this->send('/appointments'));

        // A second open appointment is refused by AppointmentService.
        $this->assertStringContainsString(__('appointments.errors.already_booked'), $this->send('/book 0 '.$when->addDay()->format('Y-m-d H:i')));
        $this->assertSame(__('telegram.book_usage'), $this->send('/book 0'));

        $this->assertStringContainsString((string) $appointment->id, $this->send('/cancel '.$appointment->id));
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_a_donor_who_donated_recently_is_told_the_next_date(): void
    {
        $user = $this->linked($this->donor());
        Donation::factory()->for($user->donor)->approved()->daysAgo(10)->create();

        $reply = $this->send('/eligibility');

        $this->assertStringContainsString(__('telegram.not_eligible'), $reply);
        $this->assertStringContainsString(today()->addDays(80)->toDateString(), $reply);
    }

    public function test_a_donor_cannot_cancel_someone_elses_appointment(): void
    {
        $this->linked($this->donor());
        $other = Appointment::factory()->create();

        $this->assertSame(__('telegram.cancel_not_found'), $this->send('/cancel '.$other->id));
        $this->assertSame(AppointmentStatus::Pending, $other->fresh()->status);
    }

    public function test_staff_get_stock_requests_and_expiring_units(): void
    {
        $this->linked($this->userWithRole('technician'));
        $unit = BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->expiresInDays(3)->create();

        $stock = $this->send('/stock o-');
        $this->assertStringContainsString('<b>O-</b>', $stock);
        $this->assertStringContainsString(BloodComponent::RedCells->label().' 1 ⚠️', $stock);
        $this->assertStringNotContainsString('<b>A+</b>', $stock);

        $this->assertStringContainsString($unit->unit_number, $this->send('/expiring'));
        $this->assertSame(__('telegram.no_requests'), $this->send('/requests'));
        $this->assertStringContainsString('pending', $this->send('/requests nonsense'));
        $this->assertStringContainsString('O+', $this->send('/stock Z+'));
    }

    public function test_commands_are_refused_without_the_permission(): void
    {
        $this->linked($this->donor());
        $this->assertSame(__('telegram.not_allowed'), $this->send('/stock'));
        $this->assertSame(__('telegram.not_allowed'), $this->send('/requests'));
        $this->assertSame(__('telegram.not_allowed'), $this->send('/expiring'));

        $this->linked($this->userWithRole('technician'), '777');
        $this->assertSame(__('telegram.not_allowed'), $this->send('/eligibility', '777'));
        $this->assertSame(__('telegram.not_allowed'), $this->send('/book 0 2030-01-01 10:00', '777'));
        $this->assertStringNotContainsString('/eligibility', $this->send('/help', '777'));
    }

    public function test_a_deactivated_user_is_treated_as_unlinked(): void
    {
        $this->linked($this->userWithRole('technician', ['is_active' => false]));

        $this->assertSame(__('telegram.link_first'), $this->send('/stock'));
    }

    public function test_replies_use_the_users_language_and_lang_changes_it(): void
    {
        $user = $this->linked($this->donor(['locale' => 'en']));

        $this->assertSame(__('telegram.lang_changed', [], 'ar'), $this->send('/lang ar'));
        $this->assertSame('ar', $user->fresh()->locale);
        $this->assertStringContainsString(__('telegram.eligible', [], 'ar'), $this->send('/eligibility'));

        // Unlinked chats follow the Telegram app language (English when we don't have it).
        $this->assertStringContainsString(__('telegram.help.title', [], 'ar'), $this->send('/help', '42', 'ar'));
        $this->assertStringContainsString(__('telegram.help.title', [], 'en'), $this->send('/help', '42', 'de'));
        $this->assertSame(__('telegram.link_first', [], 'en'), $this->send('/whatever', '42', 'en'));
    }

    public function test_notifications_also_go_to_linked_telegram_chats(): void
    {
        $linked = $this->linked($this->donor());
        $unlinked = $this->donor();
        $appointment = Appointment::factory()->for($linked->donor)->create();

        $linked->notify(new AppointmentConfirmed($appointment));
        $unlinked->notify(new AppointmentConfirmed($appointment));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/bottest-token/sendMessage')
            && $request['chat_id'] === self::CHAT
            && str_contains($request['text'], $appointment->scheduled_at->format('Y-m-d H:i')));

        // Both still get the in-app notification.
        $this->assertSame(1, $linked->notifications()->count());
        $this->assertSame(1, $unlinked->notifications()->count());
    }

    public function test_no_telegram_message_without_a_bot_token(): void
    {
        config(['services.telegram.bot_token' => null]);
        $linked = $this->linked($this->donor());

        $linked->notify(new AppointmentConfirmed(Appointment::factory()->for($linked->donor)->create()));

        Http::assertNothingSent();
        $this->assertSame(1, $linked->notifications()->count());
    }

    public function test_poll_answers_updates_and_remembers_the_offset(): void
    {
        $this->linked($this->userWithRole('technician'));

        $this->updates = [
            ['update_id' => 41, 'message' => ['chat' => ['id' => (int) self::CHAT], 'from' => ['language_code' => 'en'], 'text' => '/stock AB-']],
        ];

        $this->artisan('telegram:poll', ['--once' => true])->assertSuccessful();

        $this->assertSame(42, Cache::get(TelegramPoll::OFFSET_KEY));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'sendMessage')
            && str_contains($request['text'], '<b>AB-</b>'));
    }

    public function test_poll_refuses_to_start_without_a_token(): void
    {
        config(['services.telegram.bot_token' => '']);

        $this->artisan('telegram:poll', ['--once' => true])->assertFailed();
    }

    public function test_reminders_are_sent_for_tomorrows_open_appointments(): void
    {
        $linked = $this->linked($this->donor());
        $other = $this->donor();
        $tomorrow = today()->addDay()->setTime(10, 30);

        Appointment::factory()->for($linked->donor)->confirmed()->create(['scheduled_at' => $tomorrow]);
        Appointment::factory()->for($other->donor)->create(['scheduled_at' => $tomorrow->copy()->addHour()]);
        Appointment::factory()->for($other->donor)->cancelled()->create(['scheduled_at' => $tomorrow]);
        Appointment::factory()->for($other->donor)->create(['scheduled_at' => today()->addDays(3)]);

        $this->artisan('bloodbank:appointment-reminders')->assertSuccessful();

        $this->assertSame(1, $linked->notifications()->count());
        $this->assertSame(1, $other->notifications()->count());
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request['text'], $tomorrow->format('Y-m-d H:i')));

        $this->assertScheduled('bloodbank:appointment-reminders', '0 18 * * *');
    }
}
