<?php
// get_events.php
header('Content-Type: application/json');
require 'db.php';

try {
    $stmt = $pdo->query("
        SELECT 
          id,
          title,
          organizing_club AS organizingClub,
          DATE_FORMAT(date, '%d %b %Y') AS date,
          TIME_FORMAT(time, '%h:%i %p') AS time,
          location,
          image,
          capacity
        FROM events
        ORDER BY date, time
    ");
    $events = $stmt->fetchAll();
    echo json_encode($events);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch events']);
}
