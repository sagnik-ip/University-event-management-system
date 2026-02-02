<?php
// register.php
header('Content-Type: application/json');
require 'db.php';

// Read JSON body
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$fullName   = trim($input['fullName'] ?? '');
$studentId  = trim($input['studentId'] ?? '');
$email      = trim($input['email'] ?? '');
$eventTitle = trim($input['eventTitle'] ?? '');

if ($fullName === '' || $studentId === '' || $email === '' || $eventTitle === '') {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

try {
    // 1. Find event by title
    $stmt = $pdo->prepare("SELECT id, capacity FROM events WHERE title = ?");
    $stmt->execute([$eventTitle]);
    $event = $stmt->fetch();

    if (!$event) {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
        exit;
    }

    $eventId  = (int)$event['id'];
    $capacity = (int)$event['capacity'];

    // 2. Count current registrations for this event
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM registrations WHERE event_id = ?");
    $stmt->execute([$eventId]);
    $row       = $stmt->fetch();
    $countNow  = (int)$row['cnt'];

    if ($countNow >= $capacity) {
        echo json_encode([
            'success' => false,
            'message' => '⚠️ Registration limit reached for this event.'
        ]);
        exit;
    }

    // 3. Optional: prevent duplicate registration by same studentId + event
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM registrations WHERE event_id = ? AND student_id = ?");
    $stmt->execute([$eventId, $studentId]);
    if ((int)$stmt->fetch()['c'] > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'You are already registered for this event.'
        ]);
        exit;
    }

    // 4. Insert registration
    $stmt = $pdo->prepare("
        INSERT INTO registrations (event_id, full_name, student_id, email)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$eventId, $fullName, $studentId, $email]);

    $remaining = $capacity - $countNow - 1;

    echo json_encode([
        'success'   => true,
        'message'   => '✅ Registration successful!',
        'remaining' => $remaining
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error. Please try again later.'
    ]);
}
