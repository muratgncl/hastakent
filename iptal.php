<?php
include('baglanti.php');
session_start();

$user_id = $_SESSION['user_id'];

if (isset($_GET['randevu_id'])) {
    $randevu_id = $_GET['randevu_id'];

    $sql = "UPDATE randevular SET randevu_durumu = 'iptal' WHERE randevu_id = ? AND tc_no = ?";
    $result = sqlsrv_query($conn, $sql, array($randevu_id, $user_id));

    if ($result) {
        header("Location: hastakentonline.php?message=Randevunuz başarıyla iptal edilmiştir.");
    } else {
        header("Location: hastakentonline.php?message=Bir hata oluştu. Lütfen tekrar deneyin.");
    }
} else {
    header("Location: hastakentonline.php?message=Geçersiz işlem.");
}

sqlsrv_close($conn);
?>