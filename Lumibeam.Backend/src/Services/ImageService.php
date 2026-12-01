<?php

namespace App\Services;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    public function createVersions(
        string $originalPath,
        string $thumbnailDirectory,
        int $maxWidth = 1200,
        int $maxHeight = 1200
    ): array {
        if (!is_file($originalPath)) {
            throw new \RuntimeException('The original image does not exist.');
        }

        if ($maxWidth < 1 || $maxWidth > 5000 || $maxHeight < 1 || $maxHeight > 5000) {
            throw new \InvalidArgumentException('The maxinum needs to be between 1 and 5000 pixels.');
        }
        $this->createDirectory($thumbnailDirectory);

        $filename = basename($originalPath);
        $thumbnailPath = $thumbnailDirectory . DIRECTORY_SEPARATOR . $filename;

        $thumbnailImage = $this->manager->read($originalPath);
        $thumbnailImage->cover(300, 300);
        $encodedThumbnail = match (strtolower(pathinfo($thumbnailPath, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => $thumbnailImage->toJpeg(),
            'png' => $thumbnailImage->toPng(),
            'gif' => $thumbnailImage->toGif(),
            'webp' => $thumbnailImage->toWebp(),
            'bmp' => $thumbnailImage->toBitmap(),
            'avif' => $thumbnailImage->toAvif(),
            default => throw new \InvalidArgumentException('This image upload is not supported.'),
        };
        $encodedThumbnail->save($thumbnailPath);

        return [
            'thumbnail' => $thumbnailPath,
        ];
    }

    private function createDirectory(string $directory): void
    {
        if (!is_dir($directory)
            && !mkdir($directory, 0755, true)
            && !is_dir($directory)) {
            throw new \RuntimeException('The folder could not be made.: ' . $directory);
        }
    }
}