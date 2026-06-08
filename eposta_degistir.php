<?php
include('baglanti.php');
session_start();

$user_id = $_SESSION['user_id'];  

$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC); 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $eski_email = trim($_POST['eski_email']);
    $yeni_email = trim($_POST['yeni_email']);

    if ($eski_email == $user['email']) {
        $update_sql = "UPDATE kullanicilar SET email = ? WHERE tc_no = ?";
        if (sqlsrv_query($conn, $update_sql, array($yeni_email, $user_id))) {
            echo "<script>alert('E-posta başarıyla değiştirildi!'); window.location.href='hastakentonline.php';</script>";
        } else {
            echo "Hata oluştu.";
        }
    } else {
        echo "<script>alert('Eski e-posta yanlış!'); window.history.back();</script>";
    }
}
sqlsrv_close($conn);
?>