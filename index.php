<?php

// Front Controller - index.php
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable direct output of errors to maintain valid JSON responses
ini_set('log_errors', 1);

header("Content-Type: application/json; charset=UTF-8");

// Load database, validators, and repositories
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validators.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/services/instagram.php';
require_once __DIR__ . '/services/portfolio_import.php';

// Global error handler
set_exception_handler(function ($e) {
    error_log("Unhandled exception: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(["error" => "Internal server error"]);
    exit;
});

// Configure CORS
$allowedOrigins = [
    getenv('CLIENT_ORIGIN') ?: 'http://localhost:8080',
    getenv('ADMIN_ORIGIN') ?: 'http://localhost:3000'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && !in_array($origin, $allowedOrigins, true)) {
    http_response_code(403);
    echo json_encode(["error" => "Not allowed by CORS"]);
    exit;
}
if ($origin !== '') {
    header("Access-Control-Allow-Origin: " . $origin);
    header("Access-Control-Allow-Credentials: true");
    header("Vary: Origin");
}
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Intercept file serving for /uploads
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/uploads/(.+)$#', $uri, $matches)) {
    $filename = basename($matches[1]);
    $filePath = __DIR__ . '/uploads/' . $filename;
    if (file_exists($filePath)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        header("Content-Type: " . ($mimeType ?: 'image/jpeg'));
        readfile($filePath);
        exit;
    } else {
        http_response_code(404);
        echo json_encode(["error" => "File not found"]);
        exit;
    }
}

// Automatically boot database check & table initialization on demand
$dbBootstrapError = null;
try {
    Database::initDatabase();
} catch (Exception $e) {
    $dbBootstrapError = $e->getMessage();
    error_log("[db] Auto-initialization failed: " . $e->getMessage());
}

// Parse JSON request body
$requestBody = file_get_contents('php://input');
$body = json_decode($requestBody, true) ?: [];

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Helper function to return JSON
function jsonResponse($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Helper function to handle 404
function routeNotFound() {
    jsonResponse(["error" => "Not found"], 404);
}

// Routing logic
if ($path === '/health') {
    $dbStatus = Database::verifyConnection();
    if ($dbStatus['ok']) {
        jsonResponse([
            "ok" => true,
            "service" => "regal-knot-backend",
            "database" => "connected"
        ]);
    } else {
        jsonResponse([
            "ok" => false,
            "service" => "regal-knot-backend",
            "database" => "disconnected",
            "error" => $dbStatus['error'] ?: ($dbBootstrapError ?: "Database unavailable")
        ], 503);
    }
}

// Refuse DB-backed routes when bootstrap failed (health still works above)
if ($dbBootstrapError !== null && str_starts_with($path, '/api/')) {
    jsonResponse([
        "error" => "Database unavailable",
        "detail" => $dbBootstrapError
    ], 503);
}

// --- BOOKINGS ENDPOINTS ---
elseif ($path === '/api/bookings' && $method === 'GET') {
    $bookings = $GLOBALS['bookingStorage']->findAll();
    jsonResponse(['bookings' => $bookings]);
}
elseif ($path === '/api/bookings' && $method === 'POST') {
    $parsed = Validators::validateBooking($body);
    if (!$parsed['success']) {
        jsonResponse([
            'error' => "Please review the highlighted fields and try again.",
            'fieldErrors' => $parsed['fieldErrors']
        ], 400);
    }

    $eventTypeName = $parsed['data']['eventType'];
    $eventType = $GLOBALS['eventTypeStorage']->findByName($eventTypeName);
    if (!$eventType || !$eventType['published']) {
        jsonResponse([
            'error' => "Please review the highlighted fields and try again.",
            'fieldErrors' => [
                'eventType' => ["Please select a valid published event type"]
            ]
        ], 400);
    }

    $record = $GLOBALS['bookingStorage']->create($parsed['data']);
    jsonResponse([
        'id' => $record['id'],
        'status' => $record['status']
    ], 201);
}
elseif (preg_match('#^/api/bookings/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $id = $matches[1];
    if ($method === 'GET') {
        $booking = $GLOBALS['bookingStorage']->findById($id);
        if (!$booking) {
            jsonResponse(["error" => "Booking not found"], 404);
        }
        jsonResponse(['booking' => $booking]);
    }
    elseif ($method === 'PATCH') {
        $status = $body['status'] ?? null;
        $allowedStatuses = ["new", "contacted", "quoted", "confirmed", "declined"];
        if (!in_array($status, $allowedStatuses)) {
            jsonResponse([
                'error' => "Invalid status value",
                'fieldErrors' => [
                    'status' => ["Invalid status value"]
                ]
            ], 400);
        }

        $booking = $GLOBALS['bookingStorage']->updateStatus($id, $status);
        if (!$booking) {
            jsonResponse(["error" => "Booking not found"], 404);
        }
        jsonResponse(['booking' => $booking]);
    } else {
        routeNotFound();
    }
}

// --- PORTFOLIO ENDPOINTS ---
elseif ($path === '/api/portfolio' && $method === 'GET') {
    $publishedOnly = ($_GET['published'] ?? '') === 'true';
    $items = $GLOBALS['portfolioStorage']->findAll(['publishedOnly' => $publishedOnly]);
    jsonResponse(['items' => $items]);
}
elseif ($path === '/api/portfolio' && $method === 'POST') {
    $parsed = Validators::validatePortfolio($body, false);
    if (!$parsed['success']) {
        jsonResponse([
            'error' => "Invalid portfolio item",
            'fieldErrors' => $parsed['fieldErrors']
        ], 400);
    }

    $item = $GLOBALS['portfolioStorage']->create($parsed['data']);
    jsonResponse(['item' => $item], 201);
}
elseif ($path === '/api/portfolio/demo' && $method === 'POST') {
    $result = $GLOBALS['portfolioStorage']->seedDemo();
    if (!$result['ok']) {
        jsonResponse(['error' => $result['error']], 409);
    }
    jsonResponse(['items' => $result['items'], 'count' => count($result['items'])], 201);
}
elseif ($path === '/api/portfolio/all' && $method === 'DELETE') {
    $GLOBALS['portfolioStorage']->clearAll();
    http_response_code(204);
    exit;
}
elseif ($path === '/api/portfolio/import-instagram' && $method === 'POST') {
    $limit = isset($body['limit']) ? (int)$body['limit'] : 6;
    $result = PortfolioImportService::importPortfolioFromInstagram($limit);
    if (!$result['ok']) {
        $status = (strpos($result['error'], 'unavailable') !== false) ? 503 : 409;
        jsonResponse(['error' => $result['error']], $status);
    }
    jsonResponse(['items' => $result['items'], 'count' => $result['count']], 201);
}
elseif (preg_match('#^/api/portfolio/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $idOrSlug = $matches[1];
    if ($method === 'GET') {
        $item = $GLOBALS['portfolioStorage']->findById($idOrSlug) ?? $GLOBALS['portfolioStorage']->findBySlug($idOrSlug);
        if (!$item) {
            jsonResponse(["error" => "Portfolio item not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'PUT') {
        $parsed = Validators::validatePortfolio($body, true);
        if (!$parsed['success']) {
            jsonResponse([
                'error' => "Invalid portfolio item",
                'fieldErrors' => $parsed['fieldErrors']
            ], 400);
        }

        $item = $GLOBALS['portfolioStorage']->update($idOrSlug, $parsed['data']);
        if (!$item) {
            jsonResponse(["error" => "Portfolio item not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'DELETE') {
        $removed = $GLOBALS['portfolioStorage']->remove($idOrSlug);
        if (!$removed) {
            jsonResponse(["error" => "Portfolio item not found"], 404);
        }
        http_response_code(204);
        exit;
    } else {
        routeNotFound();
    }
}

// --- EVENT TYPES ENDPOINTS ---
elseif ($path === '/api/event-types' && $method === 'GET') {
    $publishedOnly = ($_GET['published'] ?? '') === 'true';
    $items = $GLOBALS['eventTypeStorage']->findAll(['publishedOnly' => $publishedOnly]);
    jsonResponse(['items' => $items]);
}
elseif ($path === '/api/event-types' && $method === 'POST') {
    $parsed = Validators::validateEventType($body, false);
    if (!$parsed['success']) {
        jsonResponse([
            'error' => "Invalid event type",
            'fieldErrors' => $parsed['fieldErrors']
        ], 400);
    }

    $existing = $GLOBALS['eventTypeStorage']->findByName($parsed['data']['name']);
    if ($existing) {
        jsonResponse(['error' => "An event type with this name already exists"], 409);
    }

    $item = $GLOBALS['eventTypeStorage']->create($parsed['data']);
    jsonResponse(['item' => $item], 201);
}
elseif ($path === '/api/event-types/demo' && $method === 'POST') {
    $result = $GLOBALS['eventTypeStorage']->seedDemo();
    if (!$result['ok']) {
        jsonResponse(['error' => $result['error']], 409);
    }
    jsonResponse(['items' => $result['items'], 'count' => count($result['items'])], 201);
}
elseif ($path === '/api/event-types/all' && $method === 'DELETE') {
    $GLOBALS['eventTypeStorage']->clearAll();
    http_response_code(204);
    exit;
}
elseif (preg_match('#^/api/event-types/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $id = $matches[1];
    if ($method === 'GET') {
        $item = $GLOBALS['eventTypeStorage']->findById($id);
        if (!$item) {
            jsonResponse(["error" => "Event type not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'PUT') {
        $parsed = Validators::validateEventType($body, true);
        if (!$parsed['success']) {
            jsonResponse([
                'error' => "Invalid event type",
                'fieldErrors' => $parsed['fieldErrors']
            ], 400);
        }

        if (isset($parsed['data']['name'])) {
            $existing = $GLOBALS['eventTypeStorage']->findByName($parsed['data']['name']);
            if ($existing && $existing['id'] !== $id) {
                jsonResponse(['error' => "An event type with this name already exists"], 409);
            }
        }

        $item = $GLOBALS['eventTypeStorage']->update($id, $parsed['data']);
        if (!$item) {
            jsonResponse(["error" => "Event type not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'DELETE') {
        $removed = $GLOBALS['eventTypeStorage']->remove($id);
        if (!$removed) {
            jsonResponse(["error" => "Event type not found"], 404);
        }
        http_response_code(204);
        exit;
    } else {
        routeNotFound();
    }
}

// --- SERVICES ENDPOINTS ---
elseif ($path === '/api/services' && $method === 'GET') {
    $publishedOnly = ($_GET['published'] ?? '') === 'true';
    $items = $GLOBALS['serviceStorage']->findAll(['publishedOnly' => $publishedOnly]);
    jsonResponse(['items' => $items]);
}
elseif ($path === '/api/services' && $method === 'POST') {
    $parsed = Validators::validateService($body, false);
    if (!$parsed['success']) {
        jsonResponse([
            'error' => "Invalid service",
            'fieldErrors' => $parsed['fieldErrors']
        ], 400);
    }

    $slug = $parsed['data']['slug'] ?? Validators::slugify($parsed['data']['title']);
    $existing = $GLOBALS['serviceStorage']->findBySlug($slug);
    if ($existing) {
        jsonResponse(['error' => "A service with this slug already exists"], 409);
    }

    $item = $GLOBALS['serviceStorage']->create(array_merge($parsed['data'], ['slug' => $slug]));
    jsonResponse(['item' => $item], 201);
}
elseif ($path === '/api/services/demo' && $method === 'POST') {
    $result = $GLOBALS['serviceStorage']->seedDemo();
    if (!$result['ok']) {
        jsonResponse(['error' => $result['error']], 409);
    }
    jsonResponse(['items' => $result['items'], 'count' => count($result['items'])], 201);
}
elseif ($path === '/api/services/all' && $method === 'DELETE') {
    $GLOBALS['serviceStorage']->clearAll();
    http_response_code(204);
    exit;
}
elseif (preg_match('#^/api/services/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $idOrSlug = $matches[1];
    if ($method === 'GET') {
        $item = $GLOBALS['serviceStorage']->findById($idOrSlug) ?? $GLOBALS['serviceStorage']->findBySlug($idOrSlug);
        if (!$item) {
            jsonResponse(["error" => "Service not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'PUT') {
        $parsed = Validators::validateService($body, true);
        if (!$parsed['success']) {
            jsonResponse([
                'error' => "Invalid service",
                'fieldErrors' => $parsed['fieldErrors']
            ], 400);
        }

        if (isset($parsed['data']['slug']) || isset($parsed['data']['title'])) {
            $current = $GLOBALS['serviceStorage']->findById($idOrSlug)
                ?? $GLOBALS['serviceStorage']->findBySlug($idOrSlug);
            $slug = $parsed['data']['slug']
                ?? (isset($parsed['data']['title']) ? Validators::slugify($parsed['data']['title']) : ($current ? $current['slug'] : null));
            if ($slug && $current) {
                $existing = $GLOBALS['serviceStorage']->findBySlug($slug);
                if ($existing && $existing['id'] !== $current['id']) {
                    jsonResponse(['error' => "A service with this slug already exists"], 409);
                }
            }
        }

        $item = $GLOBALS['serviceStorage']->update($idOrSlug, $parsed['data']);
        if (!$item) {
            jsonResponse(["error" => "Service not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'DELETE') {
        $removed = $GLOBALS['serviceStorage']->remove($idOrSlug);
        if (!$removed) {
            jsonResponse(["error" => "Service not found"], 404);
        }
        http_response_code(204);
        exit;
    } else {
        routeNotFound();
    }
}

// --- TESTIMONIALS ENDPOINTS ---
elseif ($path === '/api/testimonials' && $method === 'GET') {
    $publishedOnly = ($_GET['published'] ?? '') === 'true';
    $items = $GLOBALS['testimonialStorage']->findAll(['publishedOnly' => $publishedOnly]);
    jsonResponse(['items' => $items]);
}
elseif ($path === '/api/testimonials' && $method === 'POST') {
    $parsed = Validators::validateTestimonial($body, false);
    if (!$parsed['success']) {
        jsonResponse([
            'error' => "Invalid testimonial",
            'fieldErrors' => $parsed['fieldErrors']
        ], 400);
    }

    $item = $GLOBALS['testimonialStorage']->create($parsed['data']);
    jsonResponse(['item' => $item], 201);
}
elseif ($path === '/api/testimonials/demo' && $method === 'POST') {
    $result = $GLOBALS['testimonialStorage']->seedDemo();
    if (!$result['ok']) {
        jsonResponse(['error' => $result['error']], 409);
    }
    jsonResponse(['items' => $result['items'], 'count' => count($result['items'])], 201);
}
elseif ($path === '/api/testimonials/all' && $method === 'DELETE') {
    $GLOBALS['testimonialStorage']->clearAll();
    http_response_code(204);
    exit;
}
elseif (preg_match('#^/api/testimonials/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $id = $matches[1];
    if ($method === 'GET') {
        $item = $GLOBALS['testimonialStorage']->findById($id);
        if (!$item) {
            jsonResponse(["error" => "Testimonial not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'PUT') {
        $parsed = Validators::validateTestimonial($body, true);
        if (!$parsed['success']) {
            jsonResponse([
                'error' => "Invalid testimonial",
                'fieldErrors' => $parsed['fieldErrors']
            ], 400);
        }

        $item = $GLOBALS['testimonialStorage']->update($id, $parsed['data']);
        if (!$item) {
            jsonResponse(["error" => "Testimonial not found"], 404);
        }
        jsonResponse(['item' => $item]);
    }
    elseif ($method === 'DELETE') {
        $removed = $GLOBALS['testimonialStorage']->remove($id);
        if (!$removed) {
            jsonResponse(["error" => "Testimonial not found"], 404);
        }
        http_response_code(204);
        exit;
    } else {
        routeNotFound();
    }
}

// --- ENQUIRIES ENDPOINTS ---
elseif ($path === '/api/enquiries' && $method === 'GET') {
    $enquiries = $GLOBALS['enquiryStorage']->findAll();
    jsonResponse(['enquiries' => $enquiries]);
}
elseif ($path === '/api/enquiries' && $method === 'POST') {
    $parsed = Validators::validateEnquiry($body);
    if (!$parsed['success']) {
        jsonResponse([
            'error' => "Please check your details and try again.",
            'fieldErrors' => $parsed['fieldErrors']
        ], 400);
    }

    $record = $GLOBALS['enquiryStorage']->create($parsed['data']);
    jsonResponse([
        'id' => $record['id'],
        'status' => $record['status']
    ], 201);
}
elseif (preg_match('#^/api/enquiries/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $id = $matches[1];
    if ($method === 'GET') {
        $enquiry = $GLOBALS['enquiryStorage']->findById($id);
        if (!$enquiry) {
            jsonResponse(["error" => "Enquiry not found"], 404);
        }
        jsonResponse(['enquiry' => $enquiry]);
    }
    elseif ($method === 'PATCH') {
        $status = $body['status'] ?? null;
        $allowedStatuses = ["new", "contacted", "converted", "declined"];
        if (!in_array($status, $allowedStatuses)) {
            jsonResponse([
                'error' => "Invalid status value",
                'fieldErrors' => [
                    'status' => ["Invalid status value"]
                ]
            ], 400);
        }

        $enquiry = $GLOBALS['enquiryStorage']->updateStatus($id, $status);
        if (!$enquiry) {
            jsonResponse(["error" => "Enquiry not found"], 404);
        }
        jsonResponse(['enquiry' => $enquiry]);
    } else {
        routeNotFound();
    }
}

// --- INSTAGRAM PROXY ENDPOINTS ---
elseif ($path === '/api/instagram/feed' && $method === 'GET') {
    try {
        $feed = InstagramFeedService::fetchInstagramFeed();
        jsonResponse($feed);
    } catch (Exception $e) {
        $cached = InstagramFeedService::getCachedInstagramFeed();
        if (count($cached['posts']) > 0) {
            jsonResponse(array_merge($cached, [
                'stale' => true,
                'error' => $e->getMessage()
            ]));
        }
        jsonResponse([
            'error' => $e->getMessage(),
            'posts' => []
        ], 503);
    }
}
elseif (preg_match('#^/api/instagram/media/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
    $shortcode = $matches[1];
    try {
        if (InstagramFeedService::getPostByShortcode($shortcode) === null) {
            try {
                InstagramFeedService::fetchInstagramFeed();
            } catch (Exception $e) {
                // Ignore errors on feed fetch, just check if we have it in cache now
            }
        }

        $post = InstagramFeedService::getPostByShortcode($shortcode);
        if (!$post || empty($post['sourceImageUrl'])) {
            jsonResponse(["error" => "Media not found"], 404);
        }

        $media = InstagramFeedService::fetchInstagramMedia($post['sourceImageUrl']);

        header("Content-Type: " . $media['contentType']);
        header("Cache-Control: public, max-age=86400, stale-while-revalidate=604800");
        echo $media['buffer'];
        exit;
    } catch (Exception $e) {
        jsonResponse(["error" => $e->getMessage() ?: "Could not load Instagram media"], 502);
    }
}
elseif (preg_match('#^/api/instagram/video/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
    $shortcode = $matches[1];
    try {
        if (InstagramFeedService::getPostByShortcode($shortcode) === null) {
            try {
                InstagramFeedService::fetchInstagramFeed();
            } catch (Exception $e) {
                // Ignore
            }
        }

        $post = InstagramFeedService::getPostByShortcode($shortcode);
        if (!$post || empty($post['sourceVideoUrl'])) {
            jsonResponse(["error" => "Video not found"], 404);
        }

        $media = InstagramFeedService::fetchInstagramMedia($post['sourceVideoUrl']);

        $contentType = $media['contentType'];
        header("Content-Type: " . (strpos($contentType, 'video') !== false ? $contentType : "video/mp4"));
        header("Cache-Control: public, max-age=86400, stale-while-revalidate=604800");
        header("Accept-Ranges: bytes");
        echo $media['buffer'];
        exit;
    } catch (Exception $e) {
        jsonResponse(["error" => $e->getMessage() ?: "Could not load Instagram video"], 502);
    }
}

// --- FILE UPLOADS ENDPOINTS ---
elseif ($path === '/api/uploads' && $method === 'POST') {
    $uploadsDir = __DIR__ . '/uploads';
    $file = $_FILES['file'] ?? null;
    $result = handleSingleUpload($file, $uploadsDir);
    jsonResponse($result['body'], $result['status']);
}
elseif ($path === '/api/uploads/batch' && $method === 'POST') {
    $uploadsDir = __DIR__ . '/uploads';
    $files = $_FILES['files'] ?? null;
    $result = handleBatchUpload($files, $uploadsDir);
    jsonResponse($result['body'], $result['status']);
}

// --- FALLBACK 404 ---
else {
    routeNotFound();
}


// --- INTERNAL UPLOAD HELPERS ---
function handleSingleUpload($file, $uploadsDir) {
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => 400, 'body' => ['error' => 'No image file provided']];
    }
    
    $maxSize = 10 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['status' => 413, 'body' => ['error' => 'Image must be 10 MB or smaller']];
    }
    
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowedMimeTypes)) {
        return ['status' => 400, 'body' => ['error' => 'Only JPEG, PNG, WebP, and GIF images are allowed']];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $safeExtension = in_array('.' . $extension, ['.jpg', '.jpeg', '.png', '.webp', '.gif']) ? '.' . $extension : '.jpg';
    
    $filename = generateUuid4() . $safeExtension;
    
    if (!file_exists($uploadsDir)) {
        mkdir($uploadsDir, 0777, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $uploadsDir . '/' . $filename)) {
        return ['status' => 201, 'body' => [
            'url' => "/uploads/$filename",
            'filename' => $filename
        ]];
    }
    
    return ['status' => 500, 'body' => ['error' => 'Failed to save uploaded file']];
}

function handleBatchUpload($files, $uploadsDir) {
    if (!$files || empty($files['name'][0])) {
        return ['status' => 400, 'body' => ['error' => 'No image files provided']];
    }

    $maxSize = 10 * 1024 * 1024;
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $allowedExtensions = ['.jpg', '.jpeg', '.png', '.webp', '.gif'];

    $count = count($files['name']);
    if ($count > 20) {
        return ['status' => 400, 'body' => ['error' => 'Maximum of 20 files allowed']];
    }

    // Validate all files before writing any
    $pending = [];
    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            return ['status' => 400, 'body' => ['error' => 'Upload error on file ' . ($i + 1)]];
        }

        if ($files['size'][$i] > $maxSize) {
            return ['status' => 413, 'body' => ['error' => 'Image must be 10 MB or smaller']];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $files['tmp_name'][$i]);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimeTypes, true)) {
            return ['status' => 400, 'body' => ['error' => 'Only JPEG, PNG, WebP, and GIF images are allowed']];
        }

        $extension = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        $safeExtension = in_array('.' . $extension, $allowedExtensions, true) ? '.' . $extension : '.jpg';
        $pending[] = [
            'tmp' => $files['tmp_name'][$i],
            'filename' => generateUuid4() . $safeExtension,
        ];
    }

    if (!file_exists($uploadsDir)) {
        mkdir($uploadsDir, 0777, true);
    }

    $urls = [];
    $written = [];
    foreach ($pending as $index => $item) {
        $dest = $uploadsDir . '/' . $item['filename'];
        if (!move_uploaded_file($item['tmp'], $dest)) {
            foreach ($written as $path) {
                @unlink($path);
            }
            return ['status' => 500, 'body' => ['error' => 'Failed to save uploaded file ' . ($index + 1)]];
        }
        $written[] = $dest;
        $urls[] = "/uploads/" . $item['filename'];
    }

    return ['status' => 201, 'body' => ['urls' => $urls]];
}
