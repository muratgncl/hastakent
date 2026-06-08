<?php
session_start();
include('baglanti.php');

$doktortc = $_SESSION['user_id'] ?? null; 

$sql = "SELECT TOP 1 doktor_id, hastane_id FROM doktorlar WHERE tc_no = ?";
$stmt = sqlsrv_query($conn, $sql, array($doktortc));
$doktor = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

$doktorid = $doktor['doktor_id'];
$hastane_id = $doktor['hastane_id'];

$hastatc = $_POST['tc_no'];
$tahlil_kategori = $_POST['tahlil_kategori'];
$tahliller = $_POST['tahliller'];

$bugun = date('l'); 
$gunMap = [
    'Monday' => 'Pazartesi', 'Tuesday' => 'Salı', 'Wednesday' => 'Çarşamba',
    'Thursday' => 'Perşembe', 'Friday' => 'Cuma'
];
$bugun_tr = $gunMap[$bugun] ?? '';

if(is_array($tahlil_kategori)) {
    foreach ($tahlil_kategori as $index => $kategori) {
        if (!isset($tahliller[$index])) continue;

        foreach ($tahliller[$index] as $tahlil) {
            // MSSQL'de RAND() yerine NEWID() kullanılır
            $teknisyen_sql = "SELECT TOP 1 teknisyen_id FROM teknisyenler WHERE hastane_id = ? AND tek_tur = ? AND izin_gunu != ? ORDER BY NEWID()";
            $teknisyen_stmt = sqlsrv_query($conn, $teknisyen_sql, array($hastane_id, $kategori, $bugun_tr));
            $teknisyen = sqlsrv_fetch_array($teknisyen_stmt, SQLSRV_FETCH_ASSOC);
            $teknisyen_id = $teknisyen['teknisyen_id'] ?? null;

            $insert_sql = "INSERT INTO tahliller (isteyen_doktor, tc_no, tahlil_kategori, tahlil_turu, teknisyen_id, istek_tarihi) VALUES (?, ?, ?, ?, ?, GETDATE())";
            sqlsrv_query($conn, $insert_sql, array($doktorid, $hastatc, $kategori, $tahlil, $teknisyen_id));
        }
    }
}

sqlsrv_close($conn);
exit;
?>