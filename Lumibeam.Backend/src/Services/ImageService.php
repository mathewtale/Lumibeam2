<?php

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Interfaces\ImageInterface;

class ImageService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    public function createVersions(
        string $originalPath,
        string $outputDirectory,
        int $maxWidth = 1200,
        int $maxHeight = 1200
    ): array {
        if (!is_file($originalPath)) {
            throw new \RuntimeException('De originele afbeelding bestaat niet.');
        }

        if ($maxWidth < 1 || $maxWidth > 5000 || $maxHeight < 1 || $maxHeight > 5000) {
            throw new \InvalidArgumentException('De maximale afmetingen moeten tussen 1 en 5000 pixels liggen.');
        }

        $this->createDirectory($outputDirectory);

        $filename = basename($originalPath);
        $filenameWithoutExtension = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $resizedPath = $outputDirectory . DIRECTORY_SEPARATOR . $filenameWithoutExtension . '_resized.' . $extension;
        $thumbnailPath = $outputDirectory . DIRECTORY_SEPARATOR . $filenameWithoutExtension . '_thumbnail.' . $extension;

        $resizedImage = $this->manager->read($originalPath);
        $resizedImage->scaleDown($maxWidth, $maxHeight);
        $this->saveImage($resizedImage, $resizedPath);

        $thumbnailImage = $this->manager->read($originalPath);
        $thumbnailImage->cover(300, 300);
        $this->saveImage($thumbnailImage, $thumbnailPath);

        return [
            'resized' => $resizedPath,
            'thumbnail' => $thumbnailPath,
        ];
    }

    private function saveImage(ImageInterface $image, string $path): void
    {
        $encodedImage = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => $image->toJpeg(),
            'png' => $image->toPng(),
            default => throw new \InvalidArgumentException('Het afbeeldingsformaat wordt niet ondersteund.'),
        };

        $encodedImage->save($path);
    }

    private function createDirectory(string $directory): void
    {
        if (!is_dir($directory)
            && !mkdir($directory, 0755, true)
            && !is_dir($directory)) {
            throw new \RuntimeException('De map kon niet worden aangemaakt: ' . $directory);
        }
    }
}