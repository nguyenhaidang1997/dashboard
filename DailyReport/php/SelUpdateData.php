<?php
require_once('../../connection.php');
$dbh = new DBHandler();
if ($dbh->getInstance() === null) die("No database connection");

$targetId = $_POST['targetId'] ?? '';
try {
    $sql = "SELECT 
    CONCAT(m_production_numbers.id, '-', m_production_numbers.ex_production_numbers_id) AS production_number_id,
    m_production_numbers.production_number,
    t_drawing.production_date,
    t_drawing.production_time_start,
    t_drawing.production_time_end,
    t_drawing.staff_id,
    m_staff.name AS staff_name,
    t_drawing.drawing_type_id,
    t_drawing.ordersheet_id,
    t_drawing.die_number_id,
    m_dies.die_number,
    t_drawing.die_status_id,
    t_drawing.die_status_note,
    t_drawing.plug_number_id,
    m_plugs.plug_number,
    t_drawing.plug_status_id,
    t_drawing.plug_status_note,
    t_drawing.buloong_a1, t_drawing.buloong_a2,
    t_drawing.buloong_b1, t_drawing.buloong_b2,
    t_drawing.buloong_c1, t_drawing.buloong_c2,
    t_drawing.buloong_d1, t_drawing.buloong_d2,
    t_drawing.conveyor_height, t_drawing.conveyor_height_note,
    t_drawing.compress_dim, t_drawing.compress_dim_note,
    t_drawing.compress_pressure, t_drawing.compress_pressure_note,
    t_drawing.clamp_pressure, t_drawing.clamp_pressure_note,
    t_drawing.start_pull_speed, t_drawing.main_pull_speed,
    t_drawing.end_pull_speed, t_drawing.pusher_speed, t_drawing.puller_force,
    t_drawing.cutting_date, t_drawing.cutting_staff_id,
    m_staff_cut.name AS cutting_staff_name,
    t_drawing.file_url,
    t_drawing.straight, t_drawing.angle,
    t_drawing.roller_dis, t_drawing.roller_speed
FROM tube_drawing.t_drawing
LEFT JOIN tube_drawing.m_production_numbers ON m_production_numbers.id = t_drawing.production_number_id
LEFT JOIN tube_drawing.m_dies ON m_dies.id = t_drawing.die_number_id
LEFT JOIN tube_drawing.m_plugs ON m_plugs.id = t_drawing.plug_number_id
LEFT JOIN tube_drawing.m_staff ON m_staff.id = t_drawing.staff_id
LEFT JOIN tube_drawing.m_staff m_staff_cut ON m_staff_cut.id = t_drawing.cutting_staff_id
WHERE t_drawing.id = ?";
    $stmt = $dbh->getInstance()->prepare($sql);
    $stmt->execute([$targetId]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch(PDOException $e) {
    echo json_encode([["error" => $e->errorInfo[2]]]);
}
?>
