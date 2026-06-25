<?php
require_once('../../connection.php');
require_once('../../sku_map.php'); // chứa $SKU_MAP, $SKU_REVERSE, applyMap()

$dbh = new DBHandler();
if ($dbh->getInstance() === null) {
    die("No database connection");
}

/*
 * SelProductionNumberMulti.php — Tìm Mã SP theo BẤT KỲ trong 3 dạng:
 *   - Mã kéo (DB key, vd: S409A63T68X63X30)
 *   - Mã đùn (short, vd: MB63TD)
 *   - Mã mạ (display, vd: S410A63T68X63X30)
 * Trả về đúng record m_production_numbers thật + kèm cả 3 mã để FE hiển thị.
 */

$keyword = trim($_POST['production_number'] ?? '');
if ($keyword === '') {
    echo json_encode([]);
    exit;
}

// Bước 1: tìm trong $SKU_MAP xem keyword khớp short/display/db_key nào
$matchedDbKeys = [];
foreach ($SKU_MAP as $dbKey => $info) {
    if (stripos($dbKey, $keyword) !== false
        || stripos($info['short'], $keyword) !== false
        || stripos($info['display'], $keyword) !== false) {
        $matchedDbKeys[] = $dbKey;
    }
}

if (empty($matchedDbKeys)) {
    // Không khớp map tĩnh nào — fallback tìm trực tiếp trong DB như cũ
    try {
        $sql = "SELECT id, ex_production_numbers_id, production_number
                FROM tube_drawing.m_production_numbers
                WHERE production_number LIKE :kw";
        $stmt = $dbh->getInstance()->prepare($sql);
        $stmt->execute([':kw' => '%' . $keyword . '%']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo json_encode(["error" => $e->getMessage()]);
        exit;
    }
} else {
    // Khớp map tĩnh — query đúng các production_number đó
    try {
        $placeholders = implode(',', array_fill(0, count($matchedDbKeys), '?'));
        $sql = "SELECT id, ex_production_numbers_id, production_number
                FROM tube_drawing.m_production_numbers
                WHERE production_number IN ($placeholders)";
        $stmt = $dbh->getInstance()->prepare($sql);
        $stmt->execute($matchedDbKeys);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo json_encode(["error" => $e->getMessage()]);
        exit;
    }
}

// Đính kèm mã đùn (short) + mã mạ (display) vào mỗi row để FE hiển thị đủ 3 mã
$result = [];
foreach ($rows as $row) {
    $mapped = applyMap($row['production_number'], $SKU_MAP);
    $row['short_code']   = $mapped['sku'];          // mã đùn, vd MB63TD
    $row['display_code'] = $mapped['sku_display'];  // mã mạ, vd S410...
    $result[] = $row;
}

echo json_encode($result);
?>
