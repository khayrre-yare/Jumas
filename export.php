<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if(!is_logged_in()) redirect('login.php');
require_permission('reports.export');
$campus=(int)($_GET['campus']??0);
$sql="SELECT a.asset_code,a.asset_name,c.campus_name,d.department_name,cat.category_name,l.building_name,l.room_code,a.brand,a.model,a.serial_number,a.purchase_date,a.purchase_cost,a.currency_code,a.asset_condition,a.asset_status FROM assets a JOIN campuses c ON c.campus_id=a.campus_id LEFT JOIN departments d ON d.department_id=a.department_id JOIN categories cat ON cat.category_id=a.category_id LEFT JOIN locations l ON l.location_id=a.location_id";
$params=[];if($campus){$sql.=' WHERE a.campus_id=?';$params[]=$campus;}
$sql.=' ORDER BY a.asset_name';$st=db()->prepare($sql);$st->execute($params);
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="jumas-assets-'.date('Ymd').'.csv"');
$out=fopen('php://output','w');fputcsv($out,['Asset Code','Asset Name','Campus','Department','Category','Building','Room','Brand','Model','Serial Number','Purchase Date','Purchase Cost','Currency','Condition','Status']);
while($row=$st->fetch(PDO::FETCH_NUM))fputcsv($out,$row);fclose($out);
