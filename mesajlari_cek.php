<?php
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

session_start();
include('baglanti.php');

$oturumTc = $_SESSION['user_id'];  
$karsiTc = $_GET['karsi_tc'] ?? ''; 

if (!$karsiTc) {
    echo json_encode(["error" => "Karşı taraf TC gönderilmedi"]);
    exit;
}

$sql = "SELECT * FROM mesajlar 
        WHERE (gonderen_tc_no = ? AND alici_tc_no = ?) 
           OR (gonderen_tc_no = ? AND alici_tc_no = ?)
        ORDER BY gonderme_tarihi ASC";

$stmt = sqlsrv_query($conn, $sql, array($oturumTc, $karsiTc, $karsiTc, $oturumTc));

$mesajlar = [];
if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // MSSQL tarih formatını stringe çevir
        if (is_object($row['gonderme_tarihi'])) {
            $row['gonderme_tarihi'] = $row['gonderme_tarihi']->format('Y-m-d\TH:i:s');
        }
        $mesajlar[] = $row;
    }
}

echo json_encode($mesajlar);
sqlsrv_close($conn);
?>