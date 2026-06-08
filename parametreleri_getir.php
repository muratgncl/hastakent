<?php
session_start();
include('baglanti.php');

$tahlilTuruId = $_POST['tahlil_turu_id'];

$sql = "SELECT id, isim, birim, referans_min, referans_max, kategorik_mi, referans_deger_metni 
        FROM parametreler 
        WHERE tahlil_turu_id = ?";
$stmt = sqlsrv_query($conn, $sql, array($tahlilTuruId));

$parametreler = [];

if ($stmt) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $parametreler[] = $row;
    }
}

echo json_encode($parametreler);
sqlsrv_close($conn);
?>