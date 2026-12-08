<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../src/Services/FileService.php';

use App\Services\FileService;
use App\Validator\FileValidator;

$uploadDirectory = __DIR__ . '/../storage/uploads';
$fileService = new FileService($uploadDirectory);
$fileValidator = new FileValidator();

$errors = [];
$api = $_GET['api'] ?? null;

function respondWithJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    // Tell the browser that the response contains JSON.
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

// Check whether the requested endpoint is "files".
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
            'message' => 'Loading documents has failed.',
        ], 500);
    }
}

// Check whether the requested endpoint is "file" (streams a single uploaded file's bytes).
if ($api === 'file') {
    $name = basename((string) ($_GET['name'] ?? ''));
    $variant = $_GET['variant'] ?? 'original';
    $allowedVariants = ['root', 'original', 'filtered'];

    if ($name === '' || !in_array($variant, $allowedVariants, true)) {
        http_response_code(400);
        exit;
    }

    $directory = $variant === 'root' ? $uploadDirectory : $uploadDirectory . DIRECTORY_SEPARATOR . $variant;
    $path = $directory . DIRECTORY_SEPARATOR . $name;

    if (!is_file($path)) {
        http_response_code(404);
        exit;
    }

    $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
        default => 'application/octet-stream',
    };

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
    exit;
}

// Check whether the requested API endpoint exists.
if ($api !== null && !in_array($api, ['files', 'upload', 'export', 'file'], true)) {
    // Return a 404 response if the endpoint does not exist.
    respondWithJson([
        'success' => false,
        'message' => 'API-endpoint not found.',
    ], 404);
}

if ($api === 'export' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondWithJson([
        'success' => false,
        'message' => 'Use POST to create an export.',
    ], 405);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload'])) {
    $errors = [];
    $errors = array_merge($errors, $fileValidator->validateUpload($_FILES['upload']));
    $filteredUpload = $_FILES['filtered'] ?? null;

    if (is_array($filteredUpload)) {
        $errors = array_merge($errors, $fileValidator->validateUpload($filteredUpload));
    }

    if ($errors === []) {
        $storedPaths = [];
        $successMessage = '';

        try {
            $filename = $fileService->storeUpload($_FILES['upload']);
            $storedPaths[] = $uploadDirectory . DIRECTORY_SEPARATOR . 'original' . DIRECTORY_SEPARATOR . $filename;
            $successMessage = 'Original saved: ' . htmlspecialchars($filename);

            if (is_array($filteredUpload)) {
                $filteredFilename = $fileService->storeUpload($filteredUpload, true);
                $storedPaths[] = $uploadDirectory . DIRECTORY_SEPARATOR . 'filtered' . DIRECTORY_SEPARATOR . $filteredFilename;
                $successMessage .= ' | Filtered version saved: ' . htmlspecialchars($filteredFilename);
            }
        } catch (\Throwable $e) {
            foreach ($storedPaths as $storedPath) {
                if (is_file($storedPath) && !unlink($storedPath)) {
                    error_log('Lumibeam upload cleanup failed: ' . $storedPath);
                }
            }

            error_log('DocFlow upload error: ' . $e->getMessage());
            $errors[] = 'Saving or processing the file failed.';
        }
    }
    // Determine whether the upload request should receive JSON.
    $isAjaxRequest = $api === 'upload'
        || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        // Check whether the request contains multipart form data.
        || str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');

    if ($isAjaxRequest) {
        respondWithJson([
            'success' => $errors === [],
            'message' => $errors === [] ? ($successMessage ?? '') : implode(' | ', $errors),
        ], $errors === [] ? 200 : 400);
    }
}
readfile(__DIR__ . '/index.html');