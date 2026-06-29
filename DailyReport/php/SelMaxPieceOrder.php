<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$production_number_id = intval($_POST['production_number_id'] ?? 0);
if (!$production_number_id) { echo json_encode(["max_order" => 0, "last_date" => null]); exit; }

try {
    // Lấy drawing_id gần nhất liền trước (theo production_date + production_time_start)
    $stmtLast = $dbh->getInstance()->prepare(
        "SELECT d.id, d.production_date
         FROM t_drawing d
         WHERE d.production_number_id = ?
         AND EXISTS (
             SELECT 1 FROM t_finished_piece fp WHERE fp.drawing_id = d.id
         )
         ORDER BY d.production_date DESC, d.production_time_start DESC
         LIMIT 1"
    );
    $stmtLast->execute([$production_number_id]);
    $lastDrawing = $stmtLast->fetch(PDO::FETCH_ASSOC);

    if (!$lastDrawing) {
        echo json_encode(["max_order" => 0, "last_date" => null]);
        exit;
    }

    // Lấy max input_order của drawing gần nhất đó
    $stmtMax = $dbh->getInstance()->prepare(
        "SELECT COALESCE(MAX(input_order), 0) AS max_order
         FROM t_finished_piece
         WHERE drawing_id = ?"
    );
    $stmtMax->execute([$lastDrawing['id']]);
    $result = $stmtMax->fetch(PDO::FETCH_ASSOC);
    $result['last_date'] = $lastDrawing['production_date'];

    echo json_encode($result);
} catch(PDOException $e) {
    echo json_encode(["max_order" => 0, "error" => $e->getMessage()]);
}
?>
