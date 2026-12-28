<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$raw = file_get_contents('php://input');
$data_json = json_decode($raw);
if ($data_json === null && !empty($_POST)) {
    $firstKey = array_key_first($_POST);
    $data_json = json_decode($firstKey);
    if ($data_json === null) $data_json = json_decode(urldecode($raw));
}
if ($data_json === null || !is_array($data_json)) {
    echo json_encode(["error" => "Không parse được data JSON."]);
    exit;
}

$targetId = array_pop($data_json);

// Đọc piece_start_order nếu có (cuối array thứ 2)
$pieceStartOrder = 0;
if (count($data_json) > 0 && !is_array(end($data_json))) {
    $pieceStartOrder = intval(array_pop($data_json));
}

// Nếu không truyền từ JS, tự tính max hiện tại
if ($pieceStartOrder <= 0) {
    $stmtMax = $dbh->getInstance()->prepare(
        "SELECT COALESCE(MAX(input_order), 0) AS max_order 
         FROM t_finished_piece 
         JOIN t_drawing ON t_drawing.id = t_finished_piece.drawing_id
         WHERE t_drawing.production_number_id = (
             SELECT production_number_id FROM t_drawing WHERE id = ?
         )"
    );
    $stmtMax->execute([$targetId]);
    $pieceStartOrder = (int)$stmtMax->fetch(PDO::FETCH_ASSOC)['max_order'];
}

$currentOrder = $pieceStartOrder-1;

try {
    $dbh->getInstance()->beginTransaction();

    foreach ($data_json as $val) {
        $rackId   = $val[0];
        $quantity = (int) $val[3];
        $ordinal  = $val[4];

        $stmt = $dbh->getInstance()->prepare(
            "INSERT INTO tube_drawing.t_used_extrusion_rack
            (using_aging_rack_id, quantity, drawing_id, ordinal) VALUES
            (:rack_id, :qty, :did, :ordinal)"
        );
        $stmt->execute([':rack_id'=>$rackId, ':qty'=>$quantity, ':did'=>$targetId, ':ordinal'=>$ordinal]);

        for ($i = 1; $i <= $quantity; $i++) {
            $currentOrder++;
            foreach ([1, 2] as $pieceOrder) {
                $pieceCode = $currentOrder . '.' . $pieceOrder;
                $dbh->getInstance()->prepare(
                    "INSERT INTO t_finished_piece
                    (drawing_id, rack_id, input_order, piece_order, piece_code)
                    VALUES (?, ?, ?, ?, ?)"
                )->execute([$targetId, $rackId, $currentOrder, $pieceOrder, $pieceCode]);
            }
        }
    }

    $dbh->getInstance()->commit();
    echo json_encode(["status"=>"INSERTED", "total_pieces"=>($currentOrder - $pieceStartOrder) * 2, "last_order"=>$currentOrder]);
} catch (PDOException $e) {
    $dbh->getInstance()->rollBack();
    echo json_encode(["error" => $e->errorInfo[2]]);
}
?>
