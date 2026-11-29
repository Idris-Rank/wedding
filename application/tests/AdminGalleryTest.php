<?php

namespace Application\Tests;

defined('DS') or exit('No direct access.');

class AdminGalleryTest extends \PHPUnit\Framework\TestCase
{
    use \System\Testing\Http;

    /**
     * Admin gallery routes must remain protected by authentication.
     *
     * @group application
     */
    public function testGalleryPageRequiresAuthentication()
    {
        $this->get('admin/galleries')->assert_redirect('admin/login');
    }

    /**
     * The gallery source must use multipart upload validation and not accept paths.
     *
     * @group application
     */
    public function testGalleryUploadRulesRemainRestricted()
    {
        $controller = file_get_contents(path('package').'admin'.DS.'controllers'.DS.'gallery.php');

        $this->assertStringContainsString("image_path' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192", $controller);
        $this->assertStringContainsString("image_path' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192", $controller);
        $this->assertStringContainsString("'images/gallery'", $controller);
        $this->assertStringContainsString('Wedding_Upload::remove($new_image', $controller);
        $this->assertStringContainsString('if ($new_image) { Wedding_Upload::remove($gallery->image_path', $controller);
        $upload = file_get_contents(path('app').'libraries'.DS.'wedding'.DS.'upload.php');
        $this->assertStringContainsString('$allowed[$directory][$extension]', $upload);
        $this->assertStringContainsString('finfo(FILEINFO_MIME_TYPE)', $upload);
    }

    /**
     * Gallery forms must keep the upload and replacement UX intact.
     *
     * @group application
     */
    public function testGalleryFormsUseMultipartPreviewAndDeleteConfirmation()
    {
        $create = file_get_contents(path('package').'admin'.DS.'views'.DS.'galleries'.DS.'create.blade.php');
        $edit = file_get_contents(path('package').'admin'.DS.'views'.DS.'galleries'.DS.'edit.blade.php');
        $index = file_get_contents(path('package').'admin'.DS.'views'.DS.'galleries'.DS.'index.blade.php');

        $this->assertStringContainsString('enctype="multipart/form-data"', $create);
        $this->assertStringContainsString('gallery-preview', $create);
        $this->assertStringContainsString('gallery-preview', $edit);
        $this->assertStringContainsString("confirm('Hapus foto ini?')", $index);
    }
}
