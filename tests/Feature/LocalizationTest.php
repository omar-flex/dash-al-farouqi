<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_pages_default_to_english_left_to_right(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertDontSee('dir="rtl"', false)
            ->assertSee('assets/css/style.bundle.css', false)
            ->assertDontSee('style.bundle.rtl.css', false)
            ->assertSee('Sign In');
    }

    public function test_switching_language_remembers_the_choice_and_returns_to_the_page(): void
    {
        $this->from('/login')
            ->get(route('language.switch', 'ar'))
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'ar')
            ->assertCookie('locale', 'ar');
    }

    public function test_arabic_renders_right_to_left_with_arabic_text(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get('/login')
            ->assertOk()
            ->assertSee('<html lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('direction="rtl"', false)
            ->assertSee('assets/css/style.bundle.rtl.css', false)
            ->assertSee('assets/plugins/global/plugins.bundle.rtl.css', false)
            ->assertSee('IBM+Plex+Sans+Arabic', false)
            ->assertSee('تسجيل الدخول')
            // The switcher offers the other language.
            ->assertSee(route('language.switch', 'en'), false);
    }

    public function test_the_cookie_restores_the_language_after_the_session_ends(): void
    {
        $this->withCookie('locale', 'ar')
            ->get('/login')
            ->assertOk()
            ->assertSee('dir="rtl"', false);
    }

    public function test_switching_back_to_english_drops_right_to_left(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/login')->assertSee('dir="rtl"', false);

        $this->withSession(['locale' => 'en'])
            ->get('/login')
            ->assertSee('<html lang="en"', false)
            ->assertDontSee('dir="rtl"', false)
            ->assertDontSee('style.bundle.rtl.css', false);
    }

    public function test_unsupported_languages_are_rejected(): void
    {
        $this->get('/language/fr')->assertNotFound();
        $this->withSession(['locale' => 'fr'])->get('/login')->assertSee('<html lang="en"', false);
    }

    public function test_switching_never_redirects_to_another_site(): void
    {
        $this->from('https://example.org/phish')
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_arabic_validation_and_auth_messages_are_used(): void
    {
        app()->setLocale('ar');

        $this->assertSame('بيانات الدخول غير صحيحة.', __('auth.failed'));
        $this->assertStringStartsWith('حقل', __('validation.required', ['attribute' => 'x']));
    }

    /**
     * Every English UI string passed to __() / @lang() / trans() must have an Arabic
     * translation in resources/lang/ar.json, with the same :placeholders.
     */
    public function test_every_ui_string_has_an_arabic_translation(): void
    {
        $arabic = json_decode(File::get(lang_path('ar.json')), true, flags: JSON_THROW_ON_ERROR);
        $groups = collect(File::files(lang_path('ar')))->map(fn (SplFileInfo $file) => $file->getFilenameWithoutExtension())->all();

        $missing = [];
        $placeholderMismatches = [];

        foreach ($this->translationKeysInSource() as $key => $file) {
            if ($this->isGroupKey($key, $groups)) {
                continue;
            }

            if (! array_key_exists($key, $arabic)) {
                $missing[] = "$key  ($file)";

                continue;
            }

            if ($this->placeholders($key) !== $this->placeholders($arabic[$key])) {
                $placeholderMismatches[] = $key;
            }
        }

        $this->assertSame([], $missing, 'Missing Arabic translations in resources/lang/ar.json');
        $this->assertSame([], $placeholderMismatches, 'Arabic translations with different :placeholders');
    }

    public function test_arabic_translations_are_not_empty(): void
    {
        $arabic = json_decode(File::get(lang_path('ar.json')), true, flags: JSON_THROW_ON_ERROR);

        $empty = array_keys(array_filter($arabic, fn ($value) => ! is_string($value) || trim($value) === ''));

        $this->assertSame([], $empty);
    }

    /**
     * @return array<string, string> translation key => first file it appears in
     */
    private function translationKeysInSource(): array
    {
        $files = collect([app_path(), base_path('routes'), resource_path('views')])
            ->flatMap(fn (string $dir) => File::allFiles($dir))
            ->filter(fn (SplFileInfo $file) => str_ends_with($file->getFilename(), '.php'))
            // Official Arabic print forms are not translated.
            ->reject(fn (SplFileInfo $file) => str_contains($file->getPathname(), 'pdf_model'));

        $pattern = '/(?:__|trans|@lang)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\$]|\\\\.)*)")\s*[,)]/';
        $keys = [];

        foreach ($files as $file) {
            preg_match_all($pattern, $file->getContents(), $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $key = ($match[1] ?? '') !== '' ? stripslashes($match[1]) : stripslashes($match[2] ?? '');

                if ($key !== '') {
                    $keys[$key] ??= str_replace(base_path().'/', '', $file->getPathname());
                }
            }
        }

        return $keys;
    }

    /**
     * Keys like "product_traceability.title" or "auth.failed" live in PHP group files.
     */
    private function isGroupKey(string $key, array $groups): bool
    {
        return preg_match('/^([a-z_]+)\.[a-z0-9_.]+$/', $key, $match) === 1
            && (in_array($match[1], $groups, true) || in_array($match[1], ['auth', 'passwords', 'validation', 'pagination'], true));
    }

    private function placeholders(string $text): array
    {
        preg_match_all('/:([a-zA-Z_]+)/', $text, $matches);
        $names = array_unique($matches[1]);
        sort($names);

        return $names;
    }
}
