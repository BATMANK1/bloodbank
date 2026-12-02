<?php

namespace App\Services;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\RequestUrgency;
use App\Http\Requests\Donor\BookAppointmentRequest;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Answers the messages sent to the Telegram bot (SPEC §12).
 *
 * Each command checks the same permissions as the web, calls our services and
 * replies in the user's language. Chats that are not linked to an account
 * may only use /start, /help and /link.
 */
class TelegramBotService
{
    /** Commands an unlinked chat may use. */
    private const PUBLIC_COMMANDS = ['start', 'help', 'link'];

    public function __construct(
        private TelegramService $telegram,
        private TelegramLinkService $links,
        private EligibilityService $eligibility,
        private AppointmentService $appointments,
        private InventoryService $inventory,
    ) {}

    /**
     * Handle one update from getUpdates and send the reply.
     *
     * @param  array<string, mixed>  $update
     */
    public function handleUpdate(array $update): void
    {
        $chatId = data_get($update, 'message.chat.id');
        $text = data_get($update, 'message.text');

        if ($chatId === null || ! is_string($text)) {
            return;
        }

        $this->telegram->sendMessage($chatId, $this->reply((string) $chatId, $text, data_get($update, 'message.from.language_code')));
    }

    /**
     * The reply to a message, in the user's language.
     */
    public function reply(string $chatId, string $text, ?string $telegramLanguage = null): string
    {
        $previousLocale = app()->getLocale();
        $user = $this->links->userForChat($chatId);
        app()->setLocale($this->localeFor($user, $telegramLanguage));

        try {
            [$command, $args] = $this->parse($text);

            if ($user === null && ! in_array($command, self::PUBLIC_COMMANDS, true)) {
                return __('telegram.link_first');
            }

            return match ($command) {
                'start' => __('telegram.welcome', ['app' => config('app.name')])."\n\n".$this->help($user),
                'help' => $this->help($user),
                'link' => $this->link($chatId, $user, $args),
                'unlink' => $this->unlink($user),
                'lang' => $this->language($user, $args),
                'eligibility' => $this->eligibility($user),
                'appointments' => $this->appointmentList($user),
                'drives' => $this->drives($user),
                'book' => $this->book($user, $args),
                'cancel' => $this->cancel($user, $args),
                'stock' => $this->stock($user, $args),
                'requests' => $this->requests($user, $args),
                'expiring' => $this->expiring($user),
                default => __('telegram.unknown')."\n\n".$this->help($user),
            };
        } catch (ValidationException $exception) {
            return '⚠️ '.e(collect($exception->errors())->flatten()->implode("\n"));
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /**
     * "/book@BloodBankBot 3 2026-12-05 10:00" → ['book', ['3', '2026-12-05', '10:00']].
     *
     * @return array{0: string, 1: list<string>}
     */
    private function parse(string $text): array
    {
        $parts = preg_split('/\s+/', trim($text)) ?: [];
        $first = array_shift($parts) ?? '';

        if (! str_starts_with($first, '/')) {
            return ['', []];
        }

        return [Str::lower(Str::before(substr($first, 1), '@')), array_values($parts)];
    }

    private function localeFor(?User $user, ?string $telegramLanguage): string
    {
        $locales = array_keys(config('bloodbank.locales'));

        if ($user?->locale && in_array($user->locale, $locales, true)) {
            return $user->locale;
        }

        $language = Str::before((string) $telegramLanguage, '-');

        return in_array($language, $locales, true) ? $language : config('app.locale');
    }

    /**
     * The commands this user may use.
     */
    private function help(?User $user): string
    {
        $lines = ['<b>'.__('telegram.help.title').'</b>', '/start', '/help'];

        if ($user === null) {
            $lines[] = '/link CODE – '.__('telegram.help.link');

            return implode("\n", $lines)."\n\n".__('telegram.link_first');
        }

        $lines[] = '/unlink – '.__('telegram.help.unlink');
        $lines[] = '/lang en|ar – '.__('telegram.help.lang');

        if ($this->isDonor($user)) {
            $lines[] = '';
            $lines[] = '<b>'.__('telegram.help.donor').'</b>';
            $lines[] = '/eligibility – '.__('telegram.help.eligibility');
            if ($user->can('appointments.book-own')) {
                $lines[] = '/appointments – '.__('telegram.help.appointments');
                $lines[] = '/book DRIVE_ID YYYY-MM-DD HH:MM – '.__('telegram.help.book');
                $lines[] = '/cancel ID – '.__('telegram.help.cancel');
            }
        }

        if ($user->can('drives.view')) {
            $lines[] = '/drives – '.__('telegram.help.drives');
        }

        if ($user->can('inventory.view') || $user->can('requests.view')) {
            $lines[] = '';
            $lines[] = '<b>'.__('telegram.help.staff').'</b>';
            if ($user->can('inventory.view')) {
                $lines[] = '/stock [A+] – '.__('telegram.help.stock');
                $lines[] = '/expiring – '.__('telegram.help.expiring');
            }
            if ($user->can('requests.view')) {
                $lines[] = '/requests [status] – '.__('telegram.help.requests');
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<string>  $args
     */
    private function link(string $chatId, ?User $user, array $args): string
    {
        if ($user !== null) {
            return __('telegram.already_linked', ['name' => e($user->name)]);
        }

        if ($args === []) {
            return __('telegram.link_usage');
        }

        $linked = $this->links->link($args[0], $chatId);
        if ($linked === null) {
            return __('telegram.link_invalid');
        }

        app()->setLocale($this->localeFor($linked, null));

        return __('telegram.linked', ['name' => e($linked->name)])."\n\n".$this->help($linked);
    }

    private function unlink(User $user): string
    {
        $this->links->unlink($user);

        return __('telegram.unlinked');
    }

    /**
     * @param  list<string>  $args
     */
    private function language(User $user, array $args): string
    {
        $locale = $args[0] ?? '';

        if (! array_key_exists($locale, config('bloodbank.locales'))) {
            return __('telegram.lang_usage');
        }

        $user->update(['locale' => $locale]);
        app()->setLocale($locale);

        return __('telegram.lang_changed');
    }

    private function eligibility(User $user): string
    {
        if (! $this->isDonor($user)) {
            return __('telegram.not_allowed');
        }

        $result = $this->eligibility->check($user->donor);

        if ($result->eligible) {
            return '✅ '.__('telegram.eligible');
        }

        $text = '⛔ '.__('telegram.not_eligible')."\n".collect($result->reasons)->map(fn (string $reason) => '• '.e($reason))->implode("\n");

        return $text."\n".($result->nextEligibleDate
            ? __('telegram.next_date', ['date' => $result->nextEligibleDate->toDateString()])
            : __('telegram.no_next_date'));
    }

    private function appointmentList(User $user): string
    {
        if (! $this->canBook($user)) {
            return __('telegram.not_allowed');
        }

        $appointments = $user->donor->appointments()->with('bloodDrive')->latest('scheduled_at')->limit(10)->get();

        if ($appointments->isEmpty()) {
            return __('telegram.no_appointments');
        }

        return '<b>'.__('telegram.your_appointments').'</b>'."\n".$appointments->map(fn (Appointment $appointment) => sprintf(
            '#%d %s – %s (%s)',
            $appointment->id,
            $appointment->scheduled_at->format('Y-m-d H:i'),
            e($appointment->bloodDrive?->title ?? __('appointments.main_centre')),
            $appointment->status->label(),
        ))->implode("\n");
    }

    private function drives(User $user): string
    {
        if (! $user->can('drives.view')) {
            return __('telegram.not_allowed');
        }

        $drives = BloodDrive::upcoming()->withBookedCount()->orderBy('starts_at')->limit(10)->get();

        if ($drives->isEmpty()) {
            return __('telegram.no_drives');
        }

        return '<b>'.__('telegram.upcoming_drives').'</b>'."\n".$drives->map(fn (BloodDrive $drive) => sprintf(
            "#%d <b>%s</b>\n%s, %s\n%s → %s · %s · %s",
            $drive->id,
            e($drive->title),
            e($drive->location),
            e($drive->city),
            $drive->starts_at->format('Y-m-d H:i'),
            $drive->ends_at->format('H:i'),
            $drive->status->label(),
            __('telegram.places_left', ['count' => max(0, $drive->capacity - $drive->booked_count)]),
        ))->implode("\n\n");
    }

    /**
     * /book DRIVE_ID YYYY-MM-DD HH:MM (DRIVE_ID 0 = the main centre).
     *
     * @param  list<string>  $args
     */
    private function book(User $user, array $args): string
    {
        if (! $this->canBook($user)) {
            return __('telegram.not_allowed');
        }

        if (count($args) < 3) {
            return __('telegram.book_usage');
        }

        $driveId = (int) $args[0];

        // The same rules as the web booking form; AppointmentService adds eligibility and double booking.
        $form = new BookAppointmentRequest;
        $input = Validator::make(
            ['scheduled_at' => $args[1].' '.$args[2], 'blood_drive_id' => $driveId ?: null],
            $form->rules(),
            $form->messages(),
            $form->attributes(),
        )->validate();

        $appointment = $this->appointments->book(
            $user->donor,
            CarbonImmutable::parse($input['scheduled_at']),
            $driveId ? BloodDrive::findOrFail($driveId) : null,
        );

        return '✅ '.__('telegram.booked', [
            'id' => $appointment->id,
            'date' => $appointment->scheduled_at->format('Y-m-d H:i'),
            'place' => e($appointment->bloodDrive?->title ?? __('appointments.main_centre')),
        ]);
    }

    /**
     * @param  list<string>  $args
     */
    private function cancel(User $user, array $args): string
    {
        if (! $this->canBook($user)) {
            return __('telegram.not_allowed');
        }

        $appointment = isset($args[0]) && ctype_digit($args[0]) ? Appointment::find((int) $args[0]) : null;

        // AppointmentPolicy::cancelOwn: only the donor's own, still cancellable appointment.
        if ($appointment === null || ! $user->can('cancelOwn', $appointment)) {
            return __('telegram.cancel_not_found');
        }

        $this->appointments->cancelByDonor($appointment);

        return __('telegram.cancelled', ['id' => $appointment->id, 'date' => $appointment->scheduled_at->format('Y-m-d H:i')]);
    }

    /**
     * @param  list<string>  $args
     */
    private function stock(User $user, array $args): string
    {
        if (! $user->can('inventory.view')) {
            return __('telegram.not_allowed');
        }

        $type = isset($args[0]) ? Str::upper($args[0]) : null;
        if ($type !== null && ! in_array($type, BloodType::CODES, true)) {
            return __('telegram.unknown_type', ['types' => implode(' ', BloodType::CODES)]);
        }

        $rows = $this->inventory->stockSummary()
            ->filter(fn (array $row) => $type === null || $row['blood_type']->code === $type);

        $lines = ['<b>'.__('telegram.stock_title').'</b>'];
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row['counts'] as $component => $cell) {
                $cells[] = BloodComponent::from($component)->label().' '.$cell['count'].($cell['low'] ? ' ⚠️'.__('telegram.low') : '');
            }
            $lines[] = '<b>'.e($row['blood_type']->code).'</b>: '.implode(' · ', $cells);
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<string>  $args
     */
    private function requests(User $user, array $args): string
    {
        if (! $user->can('requests.view')) {
            return __('telegram.not_allowed');
        }

        $status = isset($args[0]) ? BloodRequestStatus::tryFrom(Str::lower($args[0])) : null;
        if (isset($args[0]) && $status === null) {
            return __('telegram.unknown_status', ['statuses' => implode(' ', array_column(BloodRequestStatus::cases(), 'value'))]);
        }

        $requests = BloodRequest::query()
            ->with(['hospital', 'bloodType'])
            ->withCount('bloodUnits')
            ->whereIn('status', $status ? [$status] : BloodRequestStatus::open())
            ->latest('id')
            ->limit(15)
            ->get();

        if ($requests->isEmpty()) {
            return __('telegram.no_requests');
        }

        return '<b>'.__('telegram.requests_title').'</b>'."\n".$requests->map(fn (BloodRequest $request) => sprintf(
            '%s<b>%s</b> %s – %s %s, %d/%d · %s · %s',
            $request->urgency === RequestUrgency::Emergency ? '🚨 ' : '',
            e($request->request_code),
            e($request->hospital?->name ?? ''),
            e($request->bloodType->code),
            $request->component->label(),
            $request->blood_units_count,
            $request->units_requested,
            $request->urgency->label(),
            $request->status->label(),
        ))->implode("\n");
    }

    private function expiring(User $user): string
    {
        if (! $user->can('inventory.view')) {
            return __('telegram.not_allowed');
        }

        $days = (int) config('bloodbank.expiring_soon_days');
        $units = BloodUnit::expiringWithin($days)->with('bloodType')->orderBy('expires_at')->limit(20)->get();

        if ($units->isEmpty()) {
            return __('telegram.no_expiring', ['days' => $days]);
        }

        return '<b>'.__('telegram.expiring_title', ['days' => $days]).'</b>'."\n".$units->map(fn (BloodUnit $unit) => sprintf(
            '%s – %s %s – %s',
            e($unit->unit_number),
            e($unit->bloodType->code),
            $unit->component->label(),
            $unit->expires_at->format('Y-m-d H:i'),
        ))->implode("\n");
    }

    private function isDonor(User $user): bool
    {
        return $user->can('usePortal', Donor::class);
    }

    private function canBook(User $user): bool
    {
        return $user->can('appointments.book-own') && $this->isDonor($user);
    }
}
