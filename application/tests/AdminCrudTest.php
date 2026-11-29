<?php

namespace Application\Tests;

defined('DS') or exit('No direct access.');

class AdminCrudTest extends \PHPUnit\Framework\TestCase
{
    use \System\Testing\Http;

    /**
     * All protected admin resources must reject unauthenticated requests.
     *
     * @group application
     */
    public function testCrudPagesRequireAuthentication()
    {
        foreach (['admin/events', 'admin/galleries', 'admin/gifts', 'admin/wedding'] as $uri) {
            $this->get($uri)->assert_redirect('admin/login');
        }
    }

    /**
     * Controllers must expose the CRUD methods wired by the package routes.
     *
     * @group application
     */
    public function testCrudControllersStayAlignedWithRoutes()
    {
        $controllers = [
            'event' => ['get_index', 'get_create', 'post_store', 'get_edit', 'post_update', 'post_delete'],
            'gallery' => ['get_index', 'get_create', 'post_store', 'get_edit', 'post_update', 'post_delete'],
            'gift' => ['get_index', 'get_create', 'post_store', 'get_edit', 'post_update', 'post_delete'],
            'wedding' => ['get_index', 'post_update'],
        ];

        foreach ($controllers as $name => $methods) {
            $source = file_get_contents(path('package').'admin'.DS.'controllers'.DS.$name.'.php');
            foreach ($methods as $method) {
                $this->assertStringContainsString('function '.$method, $source, $name.' controller is missing '.$method);
            }
        }
    }

    /**
     * Child resources must always be scoped to the active wedding.
     *
     * @group application
     */
    public function testChildCrudControllersKeepWeddingScope()
    {
        foreach (['event', 'gallery', 'gift'] as $name) {
            $source = file_get_contents(path('package').'admin'.DS.'controllers'.DS.$name.'.php');
            $this->assertStringContainsString("where('wedding_id', '=', \$wedding->id)", $source, $name.' controller lost wedding scoping');
        }
    }

    public function testWeddingMediaUsesUploadsInsteadOfPaths()
    {
        $controller = file_get_contents(path('package').'admin'.DS.'controllers'.DS.'wedding.php');
        $view = file_get_contents(path('package').'admin'.DS.'views'.DS.'partials'.DS.'wedding.blade.php');
        $this->assertStringContainsString("hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048", $controller);
        $this->assertStringContainsString("audio_path' => 'nullable|mimes:mp3,wav,ogg|max:2048", $controller);
        $this->assertStringContainsString('enctype="multipart/form-data"', $view);
        $this->assertStringContainsString('type="file"', $view);
        $this->assertStringNotContainsString('Path hero image', $view);
        $this->assertStringNotContainsString('Path audio', $view);
        $this->assertStringContainsString("bride_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048", $controller);
        $this->assertStringContainsString("groom_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048", $controller);
        $this->assertStringContainsString('UPLOAD_ERR_INI_SIZE', $controller);
        $this->assertStringContainsString('batas upload server 2 MB', $controller);
        $this->assertStringContainsString("['bride_image'", $view);
        $this->assertStringContainsString("['groom_image'", $view);
        $this->assertStringContainsString('post_delete_media', $controller);
        $this->assertStringContainsString("'audio_path']", $controller);
        $this->assertStringContainsString('admin/wedding/media/', $view);
        $this->assertStringContainsString("deleteWeddingMedia('audio_path')", $view);
    }

    public function testSharedUploadHelperAndRsvpDeleteStayProtected()
    {
        $helper = file_get_contents(path('app').'libraries'.DS.'wedding'.DS.'upload.php');
        $rsvp = file_get_contents(path('package').'admin'.DS.'controllers'.DS.'rsvp.php');
        $this->assertStringContainsString('class Wedding_Upload', $helper);
        $this->assertStringContainsString("Wedding_Upload::store", file_get_contents(path('package').'admin'.DS.'controllers'.DS.'gallery.php'));
        $this->assertStringContainsString("Wedding_Upload::store", file_get_contents(path('package').'admin'.DS.'controllers'.DS.'wedding.php'));
        $this->assertStringContainsString("where('wedding_id', '=', \$wedding->id)", $rsvp);
        $this->assertStringContainsString('if ($rsvp)', $rsvp);
    }

    public function testHeroImageIsUsedByPublicCover()
    {
        $cover = file_get_contents(path('app').'views'.DS.'components'.DS.'wedding'.DS.'cover.blade.php');
        $this->assertStringContainsString("\$wedding['hero_image']", $cover);
        $this->assertStringContainsString("\$wedding['bride']", $cover);
    }

    public function testCoupleImagesAreUsedByPublicCoupleSection()
    {
        $couple = file_get_contents(path('app').'views'.DS.'components'.DS.'wedding'.DS.'couple.blade.php');
        $this->assertStringContainsString("\$wedding['bride_image']", $couple);
        $this->assertStringContainsString("\$wedding['groom_image']", $couple);
    }

    public function testPublicMediaUsesConfiguredAudioAndGalleryFallbacks()
    {
        $home = file_get_contents(path('app').'views'.DS.'home.blade.php');
        $gallery = file_get_contents(path('app').'views'.DS.'components'.DS.'wedding'.DS.'gallery.blade.php');
        $this->assertStringContainsString("asset(\$wedding['audio_path'])", $home);
        $this->assertStringNotContainsString('SoundHelix', $home);
        $this->assertStringContainsString('loading="lazy"', $gallery);
        $this->assertStringContainsString('Galeri segera hadir', $gallery);
    }

    public function testRsvpFiltersAndEventTimeValidationArePresent()
    {
        $rsvp = file_get_contents(path('package').'admin'.DS.'controllers'.DS.'rsvp.php');
        $event = file_get_contents(path('package').'admin'.DS.'controllers'.DS.'event.php');
        $view = file_get_contents(path('package').'admin'.DS.'views'.DS.'rsvps'.DS.'index.blade.php');
        $this->assertStringContainsString("Input::get('attendance')", $rsvp);
        $this->assertStringContainsString("Input::get('search')", $rsvp);
        $this->assertStringContainsString('Waktu selesai harus setelah waktu mulai', $event);
        $this->assertStringContainsString('validation_rules()', $event);
        $this->assertStringContainsString("'match:/^https?:\\\\/\\\\//i'", $event);
        $this->assertStringContainsString('Total respons', $view);
        $this->assertStringContainsString('name="search"', $view);
        $this->assertStringContainsString("'sort_order' => 'nullable|integer|min:1", file_get_contents(path('package').'admin'.DS.'controllers'.DS.'gallery.php'));
    }

    public function testSampleBankingDetailsAreNotSeededOrKeptInExistingInstallations()
    {
        $seed = file_get_contents(path('app').'migrations'.DS.'2026_10_26_000005_seed_default_wedding_data.php');
        $migration = file_get_contents(path('app').'migrations'.DS.'2026_11_25_000009_remove_sample_gift_accounts.php');
        $this->assertStringNotContainsString("'account_number' => '1234567890'", $seed);
        $this->assertStringNotContainsString("'account_number' => '081234567890'", $seed);
        $this->assertStringContainsString("where('account_number', '=', '1234567890')->delete()", $migration);
        $this->assertStringContainsString("where('account_number', '=', '081234567890')->delete()", $migration);
    }

    public function testRsvpRetentionUsesLastEventAndDocumentedWindow()
    {
        $command = file_get_contents(path('app').'commands'.DS.'rsvpretention.php');
        $hooks = file_get_contents(path('app').'hooks.php');
        $this->assertStringContainsString("strtotime('-180 days')", $command);
        $this->assertStringContainsString("order_by('event_date', 'desc')", $command);
        $this->assertStringContainsString("where('wedding_id', '=', \$wedding->id)", $command);
        $this->assertStringContainsString("Schedule::command('rsvp:retention')->daily()", $hooks);
    }

    public function testAdminSidebarDoesNotShowInvitationPreviewCard()
    {
        $layout = file_get_contents(path('package').'admin'.DS.'views'.DS.'layout.blade.php');
        $this->assertStringNotContainsString('Lihat hasil undangan seperti yang diterima tamu.', $layout);
        $this->assertStringNotContainsString('Buka undangan', $layout);
    }
}
