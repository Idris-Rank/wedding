<?php
defined('DS') or exit('No direct access.');

class Wedding_Upload
{
    public static function store($file, $directory)
    {
        $allowed = [
            'images/gallery' => ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp']],
            'images/wedding' => ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp']],
            'audio/wedding' => ['mp3' => ['audio/mpeg', 'audio/mp3'], 'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'], 'ogg' => ['audio/ogg', 'application/ogg']],
        ];

        if (!isset($file['tmp_name'], $file['name'], $file['error']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) { throw new Exception('File upload tidak valid.'); }
        if (!isset($allowed[$directory])) { throw new Exception('Direktori upload tidak diizinkan.'); }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$directory][$extension])) { throw new Exception('Tipe file tidak diizinkan.'); }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $allowed[$directory][$extension], true)) { throw new Exception('Konten file tidak sesuai dengan tipe yang diizinkan.'); }

        if (strpos($directory, 'images/') === 0) {
            $dimensions = @getimagesize($file['tmp_name']);
            if (!$dimensions || $dimensions[0] > 10000 || $dimensions[1] > 10000) { throw new Exception('Dimensi gambar tidak valid atau terlalu besar. Maksimal 10.000px pada salah satu sisi.'); }
        }

        $target = path('assets').str_replace('/', DS, $directory);
        if (!is_dir($target) && !@mkdir($target, 0755, true)) { throw new Exception('Direktori upload tidak dapat dibuat.'); }
        $filename = bin2hex(openssl_random_pseudo_bytes(20)).'.'.$extension;
        \System\Foundation\Http\Upload::$allowed_extensions = [$extension];
        \System\Foundation\Http\Upload::$allowed_mime_types = [$mime];
        $upload = new \System\Foundation\Http\Upload($file['tmp_name'], $file['name'], $mime, $file['size'], $file['error']);
        $upload->move($target, $filename);
        return $directory.'/'.$filename;
    }

    public static function remove($asset_path, $directories, $extensions)
    {
        foreach ((array) $directories as $directory) {
            if (strpos((string) $asset_path, $directory.'/') !== 0) { continue; }
            $filename = basename($asset_path);
            $pattern = '/^[a-f0-9]{40}\.('.implode('|', (array) $extensions).')$/i';
            if (!preg_match($pattern, $filename)) { return; }
            $path = path('assets').str_replace('/', DS, $asset_path);
            if (is_file($path)) { @unlink($path); }
            return;
        }
    }
}
