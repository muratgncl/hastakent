<?php
session_start();
include('baglanti.php');

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id']; 

    $sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
    $result = sqlsrv_query($conn, $sql, array($user_id));
    $user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    $tc_no = $user['tc_no'];
} else { echo "Lütfen giriş yapın."; exit; }

$doktor_id = $_POST['secili_doktor'];
$hastane_id = $_POST['hastane'];
$bolum_id = $_POST['bolum'];
$gun = $_POST['gun'];

if (isset($_POST['saat'])) {
    $saat = $_POST['saat'];
} else { echo "Lütfen bir saat seçin."; exit; }

$sqlInsert = "INSERT INTO randevular (tc_no, doktor_id, hastane_id, bolum_id, randevu_tarih, randevu_saat, randevu_turu, randevu_durumu) 
              VALUES (?, ?, ?, ?, ?, ?, 'Online', 'aktif')";
$params = array($tc_no, $doktor_id, $hastane_id, $bolum_id, $gun, $saat);

if (sqlsrv_query($conn, $sqlInsert, $params)) {
    echo "<script type='text/javascript'>alert('Randevu başarıyla kaydedildi!'); window.location.href = 'goruntulu.php';</script>";
} else {
    echo "<script type='text/javascript'>alert('Hata oluştu!'); window.location.href = 'goruntulu.php';</script>";
}

sqlsrv_close($conn);
?>