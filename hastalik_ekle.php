<?php
session_start();
include('baglanti.php');

$doktortc = $_SESSION['user_id'] ?? null; 

$sql = "SELECT doktor_id FROM doktorlar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($doktortc));
$doktor = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);  
$doktorid = $doktor['doktor_id']; 

$hastatc   = $_POST['tc_no'];  
$tarih    = $_POST['tarih'];
$saat     = $_POST['saat'];
$hastaliklar = $_POST['hastalik'];
$aciklamalar = $_POST['hastalikAciklama'];

$check_query = "SELECT COUNT(*) AS count FROM hastalar WHERE tc_no = ?";
$check_result = sqlsrv_query($conn, $check_query, array($hastatc));
$row = sqlsrv_fetch_array($check_result, SQLSRV_FETCH_ASSOC);
if ($row['count'] == 0) { echo "Hastanın TC numarası bulunamadı!"; exit; }

for ($i = 0; $i < count($hastaliklar); $i++) {
    $hastalik = $hastaliklar[$i];
    $aciklama = is_array($aciklamalar) ? $aciklamalar[$i] : $aciklamalar; 

    $insert_sql = "INSERT INTO hastaliklar (tc_no, doktor_id, hastalik_adi, hastalik_aciklama, teshis_tarihi) VALUES (?, ?, ?, ?, ?)";
    sqlsrv_query($conn, $insert_sql, array($hastatc, $doktorid, $hastalik, $aciklama, $tarih));
}

echo "Hastalık başarıyla kaydedildi.";
sqlsrv_close($conn);
?>