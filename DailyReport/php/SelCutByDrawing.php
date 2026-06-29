<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$drawing_id = intval($_POST['drawing_id'] ?? 0);
if (!$drawing_id) { echo json_encode([]); exit; }

try {
    $stmt = $dbh->getInstance()->prepare(
        "SELECT ok_quantity, ng_quantity, rack_number
         FROM t_profile_cut
         WHERE drawing_id = ?
         ORDER BY id ASC"
    );
    $stmt->execute([$drawing_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch(PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
