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

$ilaclar  = $_POST['ilac'];
$dozajlar = $_POST['dozaj'];
$sikliklar = $_POST['siklik'];
$aciklamalar = $_POST['receteAciklama'];

$check_query = "SELECT COUNT(*) AS count FROM hastalar WHERE tc_no = ?";
$check_result = sqlsrv_query($conn, $check_query, array($hastatc));
$row = sqlsrv_fetch_array($check_result, SQLSRV_FETCH_ASSOC);
if ($row['count'] == 0) {
    echo "Hastanın TC numarası bulunamadı!";
    exit;
}

for ($i = 0; $i < count($ilaclar); $i++) {
    $ilac = $ilaclar[$i];
    $dozaj = $dozajlar[$i];
    $siklik = $sikliklar[$i];
    $aciklama = is_array($aciklamalar) ? $aciklamalar[$i] : $aciklamalar; 

    $insert_sql = "INSERT INTO receteler (tc_no, doktor_id, ilac_adi, dozaj, kullanım_sıklığı, aciklama) VALUES (?, ?, ?, ?, ?, ?)";
    sqlsrv_query($conn, $insert_sql, array($hastatc, $doktorid, $ilac, $dozaj, $siklik, $aciklama));
}

echo "Reçete başarıyla kaydedildi.";
sqlsrv_close($conn);
?>