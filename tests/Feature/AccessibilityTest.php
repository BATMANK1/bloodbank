<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Static checks of the Blade views against SPEC §9, so a new page cannot
 * silently drop a caption, a header scope, a label or alt text.
 */
class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string> relative path => contents
     */
    private function views(): array
    {
        $views = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            $views[$file->getRelativePathname()] = File::get($file->getPathname());
        }

        return $views;
    }

    public function test_every_table_has_a_caption_and_every_header_cell_a_scope(): void
    {
        foreach ($this->views() as $path => $html) {
            $this->assertSame(substr_count($html, '<table'), substr_count($html, '<caption'), "$path: a table without <caption>");
            $this->assertDoesNotMatchRegularExpression('/<th(?![^>]*\bscope=)[\s>]/', $html, "$path: <th> without scope");
        }
    }

    public function test_every_form_field_has_a_label(): void
    {
        foreach ($this->views() as $path => $html) {
            if (str_starts_with($path, 'components')) {
                continue;
            }

            preg_match_all('/<(?:input|select|textarea)\b(?![^>]*type="hidden")[^>]*>/', $html, $fields);
            foreach ($fields[0] as $field) {
                $this->assertMatchesRegularExpression('/\bid="([^"]+)"/', $field, "$path: field without id: $field");
                preg_match('/\bid="([^"]+)"/', $field, $id);
                $this->assertStringContainsString('for="'.$id[1].'"', $html, "$path: no <label for=\"{$id[1]}\">");
            }
        }
    }

    public function test_images_have_alt_text_and_icons_are_hidden_from_screen_readers(): void
    {
        foreach ($this->views() as $path => $html) {
            $this->assertDoesNotMatchRegularExpression('/<img(?![^>]*\balt=)[^>]*>/', $html, "$path: <img> without alt");
            $this->assertDoesNotMatchRegularExpression('/<i class="bi [^"]*"(?![^>]*aria-hidden="true")[^>]*>/', $html, "$path: icon without aria-hidden");
        }
    }

    public function test_guest_pages_have_the_language_and_accessibility_menus(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(__('app.skip_to_content'))
            ->assertSee(__('app.language'))
            ->assertSee(__('app.a11y.larger_text'))
            ->assertSee(__('app.a11y.high_contrast'))
            ->assertSee('id="main-content"', false);
    }
}
