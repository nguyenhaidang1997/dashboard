<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$drawing_id = intval($_POST['drawing_id'] ?? 0);
if (!$drawing_id) { echo json_encode([]); exit; }

try {
    $stmt = $dbh->getInstance()->prepare(
        "SELECT 
            fp.id,
            fp.piece_code,
            fp.rack_id,
            COALESCE(r.rack_number, fp.rack_id) AS rack_number,
            fp.ok_flag,
            fp.stop_time_start,
            fp.stop_time_end,
            fp.stop_reason,
            fp.scratch_type,
            fp.bend_x,
            fp.bend_y,
            fp.buloong_a,
            fp.buloong_b,
            fp.buloong_c,
            fp.buloong_d,
            fp.note
         FROM t_finished_piece fp
         LEFT JOIN extrusion.t_using_aging_rack r ON r.id = fp.rack_id
         WHERE fp.drawing_id = ?
         ORDER BY fp.input_order ASC, fp.piece_order ASC"
    );
    $stmt->execute([$drawing_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch(PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
