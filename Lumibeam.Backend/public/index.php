<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../src/Services/FileService.php';

use App\Services\FileService;
use App\Services\ImageService;
use App\Validator\FileValidator;

$fileService = new FileService(__DIR__ . '/../storage/uploads');
$fileValidator = new FileValidator();
$imageService = new ImageService();

$errors = [];
$successMessage = '';
$pdfMessage = '';
$api = $_GET['api'] ?? null;

function respondWithJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function parseResizeDimensions(array $input): array
{
    $dimensions = [];

    foreach (['max_width' => 'breedte', 'max_height' => 'hoogte'] as $field => $label) {
        $value = $input[$field] ?? '';

        if ($value === '') {
            $dimensions[$field] = 1200;
            continue;
        }

        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,3}\z/', $value)) {
            throw new \InvalidArgumentException(
                'De maximale ' . $label . ' moet een geheel getal tussen 1 en 5000 pixels zijn.'
            );
        }

        $dimension = (int) $value;
        if ($dimension > 5000) {
            throw new \InvalidArgumentException(
                'De maximale ' . $label . ' moet een geheel getal tussen 1 en 5000 pixels zijn.'
            );
        }

        $dimensions[$field] = $dimension;
    }

    return $dimensions;
}


if ($api === 'files') {
    try {
        respondWithJson([
            'success' => true,
            'files' => $fileService->listUploads(),
        ]);
    } catch (\Throwable $e) {
        error_log('DocFlow files API error: ' . $e->getMessage());
        respondWithJson([
            'success' => false,
            'message' => 'Bestanden laden is mislukt.',
        ], 500);
    }
}

if ($api !== null && !in_array($api, ['files', 'upload', 'export'], true)) {
    respondWithJson([
        'success' => false,
        'message' => 'API-endpoint niet gevonden.',
    ], 404);
}

if ($api === 'export' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondWithJson([
        'success' => false,
        'message' => 'Gebruik POST om een export te maken.',
    ], 405);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload'])) {
    $errors = [];
    $maxWidth = 1200;
    $maxHeight = 1200;

    try {
        $dimensions = parseResizeDimensions($_POST);
        $maxWidth = $dimensions['max_width'];
        $maxHeight = $dimensions['max_height'];
    } catch (\InvalidArgumentException $e) {
        $errors[] = $e->getMessage();
    }

    $errors = array_merge($errors, $fileValidator->validateUpload($_FILES['upload']));

    if ($errors === []) {
        try {
            $filename = $fileService->storeUpload($_FILES['upload']);
            $storedPath = __DIR__ . '/../storage/uploads/' . $filename;
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
                $versions = $imageService->createVersions(
                    $storedPath,
                    __DIR__ . '/../storage/uploads/resized',
                    __DIR__ . '/../storage/uploads/thumbnails',
                    $maxWidth,
                    $maxHeight
                );

                $successMessage = 'File saved and processed: ' . htmlspecialchars($filename)
                    . ' | thumbnail: ' . htmlspecialchars(basename($versions['thumbnail']))
                    . ' | maximum dimensions: ' . $maxWidth . ' x ' . $maxHeight . ' px';
            } else {
                $successMessage = 'File saved: ' . htmlspecialchars($filename);
            }
        } catch (\Throwable $e) {
            error_log('DocFlow upload error: ' . $e->getMessage());
            $errors[] = 'Saving or processing the file failed.';
        }
    }

    $isAjaxRequest = $api === 'upload'
        || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        || str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');

    if ($isAjaxRequest) {
        respondWithJson([
            'success' => $errors === [],
            'message' => $errors === [] ? $successMessage : implode(' | ', $errors),
        ], $errors === [] ? 200 : 400);
    }
}
readfile(__DIR__ . '/index.html');