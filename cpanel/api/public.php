<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require dirname(__DIR__) . '/includes/bootstrap.php';

$action = $_GET['action'] ?? 'bootstrap';

try {
    if ($action === 'bootstrap') {
        echo json_encode([
            'settings' => db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(),
            'gallery' => db()->query('SELECT id, title, description, category, file_path, thumb_path, media_type FROM gallery_items WHERE is_published = 1 ORDER BY sort_order, id DESC')->fetchAll(),
            'news' => db()->query('SELECT id, title, summary, body, image_path, published_at FROM news_items WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT 12')->fetchAll(),
            'leadership' => db()->query('SELECT full_name, role_title, bio, photo_path, group_name FROM leadership WHERE is_published = 1 ORDER BY sort_order, id')->fetchAll(),
            'pages' => db()->query('SELECT slug, title, eyebrow, intro, body FROM pages')->fetchAll(),
        ]);
        exit;
    }

    if ($action === 'inquiry' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $stmt = db()->prepare('INSERT INTO inquiries (full_name, gender, contact, email, inquiry_type, subject, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            trim((string) ($input['name'] ?? '')),
            trim((string) ($input['gender'] ?? '')),
            trim((string) ($input['contact'] ?? '')),
            trim((string) ($input['email'] ?? '')),
            trim((string) ($input['inquiryType'] ?? '')),
            trim((string) ($input['subject'] ?? '')),
            trim((string) ($input['message'] ?? '')),
        ]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'application' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $stmt = db()->prepare('INSERT INTO applications (applicant_type, student_name, payload_json) VALUES (?, ?, ?)');
        $stmt->execute([
            ($input['applicantType'] ?? '') === 'alevel' ? 'alevel' : 'olevel',
            trim((string) ($input['studentName'] ?? 'Applicant')),
            json_encode($input),
        ]);
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Unknown action']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'The school database is not available yet.']);
}
