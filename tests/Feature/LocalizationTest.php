<?php

namespace Tests\Feature;

use App\Enums\BloodRequestStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_is_the_default_and_left_to_right(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee(__('auth.login'));
    }

    public function test_a_guest_can_switch_to_arabic(): void
    {
        $this->from(route('login'))
            ->post(route('locale.switch'), ['locale' => 'ar'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'ar');

        $this->get(route('login'))
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('app-rtl', false)
            ->assertSee(trans('auth.login', [], 'ar'));
    }

    public function test_switching_saves_the_language_on_the_user(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole('technician');

        $this->actingAs($user)->post(route('locale.switch'), ['locale' => 'ar'])->assertRedirect();

        $this->assertSame('ar', $user->fresh()->locale);
    }

    public function test_the_saved_language_is_used_in_a_new_session(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole('technician');
        $user->update(['locale' => 'ar']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee(trans('app.dashboard.title', [], 'ar'));
    }

    public function test_the_session_choice_wins_over_the_saved_language(): void
    {
        $this->seedRoles();
        $user = $this->userWithRole('technician');
        $user->update(['locale' => 'ar']);

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get('/dashboard')
            ->assertSee('<html lang="en" dir="ltr">', false);
    }

    public function test_an_unknown_language_is_rejected(): void
    {
        $this->post(route('locale.switch'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->assertNull(session('locale'));
    }

    public function test_enum_labels_dates_and_validation_follow_the_language(): void
    {
        app()->setLocale('ar');

        $this->assertNotSame(trans('enums.blood_request_status.pending', [], 'en'), BloodRequestStatus::Pending->label());
        $this->assertSame(trans('validation.required', ['attribute' => 'x'], 'ar'), __('validation.required', ['attribute' => 'x']));
        $this->assertNotSame('The x field is required.', __('validation.required', ['attribute' => 'x']));

        $this->post(route('locale.switch'), ['locale' => 'ar']);
        $this->get(route('login'));
        $this->assertSame('ar', now()->getLocale());
    }

    public function test_the_layout_has_the_language_switcher_and_accessibility_menu_in_order(): void
    {
        $this->seedRoles();

        $this->actingAs($this->userWithRole('donor'))
            ->get('/dashboard')
            ->assertSeeInOrder([
                __('app.name'),
                __('app.language'),
                __('app.a11y.menu'),
                __('notifications.title'),
                __('app.account_menu'),
            ])
            ->assertSee('data-a11y-toggle="a11y-large-text"', false)
            ->assertSee('data-a11y-toggle="a11y-high-contrast"', false)
            ->assertSee('العربية');
    }

    public function test_english_and_arabic_have_exactly_the_same_keys(): void
    {
        foreach (File::files(lang_path('en')) as $file) {
            $name = $file->getFilename();
            $this->assertFileExists(lang_path('ar/'.$name), "lang/ar/$name is missing");

            $english = array_keys(Arr::dot(require $file->getPathname()));
            $arabic = array_keys(Arr::dot(require lang_path('ar/'.$name)));
            sort($english);
            sort($arabic);

            $this->assertSame([], array_values(array_diff($english, $arabic)), "Keys missing in lang/ar/$name");
            $this->assertSame([], array_values(array_diff($arabic, $english)), "Extra keys in lang/ar/$name");
        }

        $this->assertSame(count(File::files(lang_path('en'))), count(File::files(lang_path('ar'))));

        $englishJson = array_keys(json_decode(File::get(lang_path('en.json')), true));
        $arabicJson = array_keys(json_decode(File::get(lang_path('ar.json')), true));
        sort($englishJson);
        sort($arabicJson);
        $this->assertSame($englishJson, $arabicJson, 'lang/en.json and lang/ar.json differ');
    }

    public function test_arabic_texts_are_translated(): void
    {
        $untranslated = [];

        foreach (File::files(lang_path('ar')) as $file) {
            $english = Arr::dot(require lang_path('en/'.$file->getFilename()));

            foreach (Arr::dot(require $file->getPathname()) as $key => $value) {
                if (! is_string($value)) {
                    continue;
                }
                $withoutPlaceholders = preg_replace('/:[a-z_]+|\{[^}]*\}|\[[^\]]*\]/i', '', $value);
                if ($value === ($english[$key] ?? null) && preg_match('/[A-Za-z]{3,}/', $withoutPlaceholders)) {
                    $untranslated[] = $file->getFilename().': '.$key;
                }
            }
        }

        $this->assertSame([], $untranslated, 'Arabic values still in English');
    }

    /**
     * A quick scan: after removing Blade echoes, directives, comments, scripts
     * and tags, no English words may be left in a view, and labels written in
     * attributes (aria-label, title, alt, placeholder) must use __() too.
     */
    public function test_blade_views_have_no_hard_coded_english(): void
    {
        $problems = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $html = File::get($file->getPathname());

            $html = preg_replace('/\{\{--.*?--\}\}/s', '', $html);
            $html = preg_replace('/<script\b.*?<\/script>|<style\b.*?<\/style>/is', '', $html);
            $html = preg_replace('/@php\b(?!\s*\().*?@endphp/s', '', $html);
            $html = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', '', $html);

            if (preg_match_all('/(?<![:\w-])(?:aria-label|title|alt|placeholder)="([^"]*[A-Za-z]{2,}[^"]*)"/', $html, $matches)) {
                foreach ($matches[1] as $text) {
                    $problems[] = $file->getRelativePathname().': attribute "'.$text.'"';
                }
            }

            $html = preg_replace('/@\w+(\s*\((?:[^()]++|(?1))*\))?/', '', $html);
            $html = preg_replace('/<(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>/s', '', $html);
            $html = preg_replace('/&[a-z]+;|&#\d+;/i', '', $html);

            if (preg_match_all('/[A-Za-z]{2,}(?:[^\S\n]+[A-Za-z]+)*/', $html, $matches)) {
                foreach ($matches[0] as $text) {
                    $problems[] = $file->getRelativePathname().': "'.$text.'"';
                }
            }
        }

        $this->assertSame([], $problems, 'Hard-coded English found in Blade views');
    }
}
