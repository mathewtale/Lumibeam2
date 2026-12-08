<?php

namespace App\Services;

class FileService
{
    public function __construct(private readonly string $uploadDirectory)
    {
        $this->ensureDirectoryExists($this->uploadDirectory);
        $this->ensureDirectoryExists($this->uploadDirectory . DIRECTORY_SEPARATOR . 'original');
        $this->ensureDirectoryExists($this->uploadDirectory . DIRECTORY_SEPARATOR . 'filtered');
    }

    public function listUploads(): array
    {
        $files = [];

        // Include root-level files from earlier uploads as well as both current folders.
        $directories = [
            'root' => $this->uploadDirectory,
            'original' => $this->uploadDirectory . DIRECTORY_SEPARATOR . 'original',
            'filtered' => $this->uploadDirectory . DIRECTORY_SEPARATOR . 'filtered',
        ];

        foreach ($directories as $variant => $directory) {
            foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $file) {
                if (!$file->isFile()) {
                    continue;
                }

                $extension = strtolower($file->getExtension());
                $type = match ($extension) {
                    'jpg', 'jpeg', 'png' => 'Afbeelding',
                    'xls', 'xlsx', 'csv' => 'Excel',
                    'pdf' => 'PDF',
                    default => 'Bestand',
                };

                $files[] = [
                    'name' => $file->getFilename(),
                    'variant' => $variant,
                    'type' => $type,
                    'size' => $file->getSize(),
                    'modified' => date(DATE_ATOM, $file->getMTime()),
                ];
            }
        }

        usort($files, static fn (array $first, array $second): int =>
            strcmp($second['modified'], $first['modified'])
        );

        return $files;
    }

    public function storeUpload(array $upload, bool $isFiltered = false): string
    {
        if (!isset($upload['tmp_name'], $upload['name'])
            || !is_string($upload['tmp_name'])
            || !is_string($upload['name'])) {
            throw new \RuntimeException('The upload data is invalid.');
        }

        // Keep original uploads separate from their filtered versions.
        $destinationDirectory = $this->uploadDirectory . DIRECTORY_SEPARATOR
            . ($isFiltered ? 'filtered' : 'original');
        $this->ensureDirectoryExists($destinationDirectory);
        $filename = $this->createUniqueFilename((string) $upload['name'], $isFiltered);
        $targetPath = $destinationDirectory . DIRECTORY_SEPARATOR . $filename;

        if (!is_uploaded_file((string) $upload['tmp_name']) || !move_uploaded_file((string) $upload['tmp_name'], $targetPath)) {
            throw new \RuntimeException('The file cannot be saved.');
        }

        return $filename;
    }

    private function ensureDirectoryExists(string $directory): void
    {
        if (!is_dir($directory)
            && !mkdir($directory, 0755, true)
            && !is_dir($directory)) {
            throw new \RuntimeException('The upload directory could not be created.');
        }
    }

    private function createUniqueFilename(string $originalName, bool $isFiltered = false): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $randomName = date('ymd_His') . '_' . bin2hex(random_bytes(16));
        $suffix = $isFiltered ? '_filter' : '';

        return $extension !== '' ? $randomName . $suffix . '.' . $extension : $randomName . $suffix;
    }
}