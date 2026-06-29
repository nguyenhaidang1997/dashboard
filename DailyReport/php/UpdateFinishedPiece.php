<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$piece_id = intval($_POST['piece_id'] ?? 0);
$field    = $_POST['field'] ?? '';
$value    = $_POST['value'] ?? null;

$allowed = ['stop_time_start','stop_time_end','stop_reason','scratch_type',
            'bend_x','bend_y','buloong_a','buloong_b','buloong_c','buloong_d',
            'note','ok_flag'];

if (!$piece_id || !in_array($field, $allowed)) {
    echo json_encode(['error' => 'Invalid: ' . $field]);
    exit;
}

try {
    $dbh->getInstance()->prepare(
        "UPDATE t_finished_piece SET `$field` = ? WHERE id = ?"
    )->execute([$value ?: null, $piece_id]);
    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
