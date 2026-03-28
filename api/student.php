<?php
// ================================================================
//  Student API — JSON endpoint
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
header('Content-Type: application/json; charset=utf-8');
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode([]); exit; }
$s = $db->prepare("SELECT * FROM students WHERE id=? AND school_id=?");
$s->execute([$id, currentSchoolId()]);
echo json_encode($s->fetch() ?: []);
