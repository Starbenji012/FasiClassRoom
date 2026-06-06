<?php
namespace App;

class FichierManager
{
    private int $maxBytes = 20971520; // 20 * 1024 * 1024
    private array $allowedImageMime = ['image/jpeg','image/png','image/gif','image/webp'];
    private array $allowedDocs = ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    public function __construct(private string $uploadDir) {
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
    }

    public function validateSize(int $size): bool {
        return $size > 0 && $size <= $this->maxBytes;
    }

    public function sanitizeFilename(string $name): string {
        $name = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $name);
        return substr($name, 0, 200);
    }

    public function saveUpload(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload error ' . $file['error']);
        }
        if (!$this->validateSize($file['size'])) {
            throw new \RuntimeException('File too large');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $safeName = $this->sanitizeFilename($file['name']);
        $ext = pathinfo($safeName, PATHINFO_EXTENSION);
        $targetName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = rtrim($this->uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $targetName;

        if (in_array($mime, $this->allowedImageMime, true)) {
            $this->compressImageGD($file['tmp_name'], $targetPath, 75);
        } else {
            if (!in_array($mime, array_merge($this->allowedImageMime, $this->allowedDocs), true)) {
                throw new \RuntimeException('MIME type not allowed: ' . $mime);
            }
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                throw new \RuntimeException('Failed to move uploaded file.');
            }
        }

        return ['path'=>$targetPath, 'mime'=>$mime, 'size'=>filesize($targetPath), 'original_name'=>$safeName];
    }

    private function compressImageGD(string $srcPath, string $destPath, int $quality = 75): bool
    {
        $info = getimagesize($srcPath);
        if ($info === false) {
            throw new \RuntimeException('Invalid image file');
        }
        [$width, $height, $type] = $info;
        switch ($type) {
            case IMAGETYPE_JPEG:
                $img = imagecreatefromjpeg($srcPath);
                $result = imagejpeg($img, $destPath, $quality);
                imagedestroy($img);
                return $result;
            case IMAGETYPE_PNG:
                $img = imagecreatefrompng($srcPath);
                $pngQuality = (int) round((100 - $quality) / 10);
                $result = imagepng($img, $destPath, $pngQuality);
                imagedestroy($img);
                return $result;
            case IMAGETYPE_GIF:
                $img = imagecreatefromgif($srcPath);
                $result = imagegif($img, $destPath);
                imagedestroy($img);
                return $result;
            case IMAGETYPE_WEBP:
                if (function_exists('imagecreatefromwebp')) {
                    $img = imagecreatefromwebp($srcPath);
                    $result = imagewebp($img, $destPath, $quality);
                    imagedestroy($img);
                    return $result;
                }
                return move_uploaded_file($srcPath, $destPath);
            default:
                throw new \RuntimeException('Unsupported image type');
        }
    }
}
