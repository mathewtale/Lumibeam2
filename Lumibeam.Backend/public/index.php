<?php
// Load Composer dependencies and the application file service.
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../src/Services/FileService.php';

use App\Services\FileService;
use App\Validator\FileValidator;

$uploadDirectory = __DIR__ . '/../storage/uploads';
$fileService = new FileService($uploadDirectory);
$fileValidator = new FileValidator();

// Store validation errors and read the optional API route from the query string.
$errors = [];
$api = $_GET['api'] ?? null;

// Send a JSON response and stop execution.
function respondWithJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

// Files API: return all uploaded files.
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

// Validate the requested file name and variant to ensure only allowed file types and variants can be accessed.
if ($api === 'file') {
    $name = basename((string) ($_GET['name'] ?? ''));
    $variant = $_GET['variant'] ?? 'original';
    $allowedVariants = ['root', 'original', 'filtered'];

    if ($name === '' || !in_array($variant, $allowedVariants, true)) {
        http_response_code(400);
        exit;
    }

    // Build the requested file path, with "root" referring to the upload directory.
    $directory = $variant === 'root' ? $uploadDirectory : $uploadDirectory . DIRECTORY_SEPARATOR . $variant;
    $path = $directory . DIRECTORY_SEPARATOR . $name;

    if (!is_file($path)) {
        http_response_code(404);
        exit;
    }

    // Match the response content type to the file extension.
    $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
        default => 'application/octet-stream',
    };

    // Stream the file directly to the browser.
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
    exit;
}

// Reject unknown API routes before processing the rest of the request.
if ($api !== null && !in_array($api, ['files', 'upload', 'export', 'file'], true)) {
    respondWithJson([
        'success' => false,
        'message' => 'API-endpoint not found.',
    ], 404);
}

// Export requests must use POST.
if ($api === 'export' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondWithJson([
        'success' => false,
        'message' => 'Use POST to create an export.',
    ], 405);
}

// Upload route: validate and save submitted files.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['upload'])) {
    $errors = [];
    $errors = array_merge($errors, $fileValidator->validateUpload($_FILES['upload']));

    // Read and optionally validate a separately submitted filtered copy.
    $filteredUpload = $_FILES['filtered'] ?? null;

    if (is_array($filteredUpload)) {
        $errors = array_merge($errors, $fileValidator->validateUpload($filteredUpload));
    }

    // Only store files when every submitted upload passed validation.
    if ($errors === []) {
        $storedPaths = [];
        $successMessage = '';

        try {
            // Store the original upload and report its saved filename.
            $filename = $fileService->storeUpload($_FILES['upload']);
            $storedPaths[] = $uploadDirectory . DIRECTORY_SEPARATOR . 'original' . DIRECTORY_SEPARATOR . $filename;
            $successMessage = 'Original saved: ' . htmlspecialchars($filename);

            if (is_array($filteredUpload)) {
                // Store the filtered image separately and include it in the success message.
                $filteredFilename = $fileService->storeUpload($filteredUpload, true);
                $storedPaths[] = $uploadDirectory . DIRECTORY_SEPARATOR . 'filtered' . DIRECTORY_SEPARATOR . $filteredFilename;
                $successMessage .= ' | Filtered version saved: ' . htmlspecialchars($filteredFilename);
            }
        } catch (\Throwable $e) {
            // Roll back files stored earlier in this request if saving fails.
            foreach ($storedPaths as $storedPath) {
                if (is_file($storedPath) && !unlink($storedPath)) {
                    error_log('Lumibeam upload cleanup failed: ' . $storedPath);
                }
            }

            error_log('DocFlow upload error: ' . $e->getMessage());
            $errors[] = 'Saving or processing the file failed.';
        }
    }

    // Determine whether the upload request should receive JSON instead of the HTML page.
    $isAjaxRequest = $api === 'upload'
        || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        || str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');

    if ($isAjaxRequest) {
        // Return success or validation/storage errors as JSON.
        respondWithJson([
            'success' => $errors === [],
            'message' => $errors === [] ? ($successMessage ?? '') : implode(' | ', $errors),
        ], $errors === [] ? 200 : 400);
    }
}

readfile(__DIR__ . '/index.html');