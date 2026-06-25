<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) {
    die("No database connection");
}
$db = $dbh->getInstance();

/*
 * SyncToPlanActual.php — Cầu nối DailyReport → Dashboard KH/TT
 *
 * Gọi sau khi InsCutData.php (lần đầu nhập) hoặc UpdateSummaryQty.php
 * (admin sửa tay) ghi xong t_profile_cut cho 1 drawing_id.
 *
 * Logic: TÍNH LẠI TỪ ĐẦU (không cộng dồn) tổng TT của đúng (tháng, ngày, SKU)
 * đó bằng cách SUM toàn bộ t_profile_cut của MỌI t_drawing record cùng
 * ngày + cùng SKU (1 ngày có thể có nhiều lần kéo cùng 1 mã SP).
 * Tính lại từ đầu mỗi lần — tránh lỗi cộng dồn sai nếu admin sửa đi sửa lại.
 *
 * TT = OK + NG (tổng số cây đã kéo qua công đoạn, không chỉ riêng hàng tốt)
 * — khớp với cách SelSummary.php đang tính total_qty.
 *
 * Input: drawing_id (POST)
 * Output: {success, month, day, sku_db, tt} hoặc {success:false, error}
 */

$drawing_id = intval($_POST['drawing_id'] ?? 0);
if (!$drawing_id) {
    echo json_encode(['success' => false, 'error' => 'Thiếu drawing_id']);
    exit;
}

try {
    // Bước 1: xác định ngày + SKU của drawing_id này
    $stmt = $db->prepare("
        SELECT d.production_date, d.production_number_id, p.production_number AS sku_db
        FROM t_drawing d
        LEFT JOIN m_production_numbers p ON p.id = d.production_number_id
        WHERE d.id = ?
    ");
    $stmt->execute([$drawing_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !$row['production_date'] || !$row['sku_db']) {
        echo json_encode(['success' => false, 'error' => 'Không tìm thấy drawing_id hoặc thiếu production_date/SKU']);
        exit;
    }

    $month   = substr($row['production_date'], 0, 7);
    $day     = intval(substr($row['production_date'], 8, 2));
    $sku_db  = $row['sku_db'];
    $prod_id = $row['production_number_id'];

    // Bước 2: SUM toàn bộ t_profile_cut của MỌI t_drawing cùng ngày + cùng SKU
    $stmt2 = $db->prepare("
        SELECT COALESCE(SUM(pc.ok_quantity + pc.ng_quantity), 0) AS total_tt
        FROM t_drawing d
        LEFT JOIN t_profile_cut pc ON pc.drawing_id = d.id
        WHERE d.production_date = ? AND d.production_number_id = ?
    ");
    $stmt2->execute([$row['production_date'], $prod_id]);
    $total_tt = intval($stmt2->fetch(PDO::FETCH_ASSOC)['total_tt']);

    // Bước 3: ghi (absolute, không cộng dồn) vào t_plan_actual, đánh dấu source=daily_report
    // (source=daily_report khiến save_plan/import_excel của Dashboard không ghi đè được nữa —
    //  xem điều kiện IF(source='daily_report',...) trong api_plan_actual.php / api_excel.php)
    $db->prepare("
        INSERT INTO t_plan_actual (month, day, sku_db, tt, source, updated_by)
        VALUES (?, ?, ?, ?, 'daily_report', 'daily_report')
        ON DUPLICATE KEY UPDATE
            tt = VALUES(tt), source = 'daily_report', updated_at = CURRENT_TIMESTAMP
    ")->execute([$month, $day, $sku_db, $total_tt]);

    echo json_encode(['success' => true, 'month' => $month, 'day' => $day, 'sku_db' => $sku_db, 'tt' => $total_tt]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
