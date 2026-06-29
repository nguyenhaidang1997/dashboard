<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$drawing_id = intval($_POST['drawing_id'] ?? 0);
if (!$drawing_id) { echo json_encode(['error' => 'Missing drawing_id']); exit; }

try {
    $dbh->getInstance()->prepare(
        "DELETE FROM t_profile_cut WHERE drawing_id = ?"
    )->execute([$drawing_id]);
    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
