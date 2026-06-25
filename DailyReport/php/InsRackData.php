<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) {
    die("No database connection");
}

/*
 * InsRackData.php v3
 * Fix: hỗ trợ cả 2 cách jQuery gửi data:
 *   - raw JSON body (php://input) — khi JS gửi JSON.stringify() với contentType json
 *   - URL-encoded string (mặc định jQuery) — khi JS gửi JSON.stringify() không có contentType
 * v2: sinh t_finished_piece (mã cây 1.1/1.2) khi Save
 */

$raw = file_get_contents('php://input');

// Thử parse raw body trước
$data_json = json_decode($raw);

// Nếu raw body không phải JSON hợp lệ → thử đọc từ $_POST key đầu tiên
if ($data_json === null && !empty($_POST)) {
    $firstKey = array_key_first($_POST);
    $data_json = json_decode($firstKey);
    // Nếu vẫn null → thử decode URL-encoded value
    if ($data_json === null) {
        $data_json = json_decode(urldecode($raw));
    }
}

if ($data_json === null || !is_array($data_json)) {
    echo json_encode(["error" => "Không parse được data JSON. Raw: " . substr($raw, 0, 200)]);
    exit;
}

$targetId = array_pop($data_json);

try {
    $dbh->getInstance()->beginTransaction();

    // Lấy input_order lớn nhất đã tồn tại cho drawing_id này
    $stmtMax = $dbh->getInstance()->prepare(
        "SELECT COALESCE(MAX(input_order), 0) AS max_order FROM t_finished_piece WHERE drawing_id = :did"
    );
    $stmtMax->execute([':did' => $targetId]);
    $currentOrder = (int) $stmtMax->fetch(PDO::FETCH_ASSOC)['max_order'];

    if (count($data_json) > 0) {
        foreach ($data_json as $val) {
            $rackId   = $val[0];
            $quantity = (int) $val[3];
            $ordinal  = $val[4];

            // Lưu rack đã dùng — giữ nguyên logic gốc
            $sql = "INSERT INTO tube_drawing.t_used_extrusion_rack
                (using_aging_rack_id, quantity, drawing_id, ordinal) VALUES
                (:rack_id, :qty, :did, :ordinal)";
            $stmt = $dbh->getInstance()->prepare($sql);
            $stmt->execute([
                ':rack_id' => $rackId,
                ':qty'     => $quantity,
                ':did'     => $targetId,
                ':ordinal' => $ordinal
            ]);

            // Sinh N×2 cây thành phẩm
            for ($i = 1; $i <= $quantity; $i++) {
                $currentOrder++;
                foreach ([1, 2] as $pieceOrder) {
                    $pieceCode = $currentOrder . '.' . $pieceOrder;
                    $stmtPiece = $dbh->getInstance()->prepare(
                        "INSERT INTO t_finished_piece
                        (drawing_id, rack_id, input_order, piece_order, piece_code)
                        VALUES (:did, :rack_id, :input_order, :piece_order, :piece_code)"
                    );
                    $stmtPiece->execute([
                        ':did'         => $targetId,
                        ':rack_id'     => $rackId,
                        ':input_order' => $currentOrder,
                        ':piece_order' => $pieceOrder,
                        ':piece_code'  => $pieceCode
                    ]);
                }
            }
        }
    }

    $dbh->getInstance()->commit();
    echo json_encode(["status" => "INSERTED", "total_pieces" => $currentOrder * 2]);
} catch (PDOException $e) {
    $dbh->getInstance()->rollBack();
    echo json_encode(["error" => $e->errorInfo[2]]);
}
?>
