<?php 
include('baglanti.php');

$tc_no = $_POST['tc_no'];
$isimsoyisim = $_POST['isimsoyisim'];
$cinsiyet = $_POST['cinsiyet'];
$telefon_no = $_POST['telefon_no'];
$email = $_POST['email'];
$dogtar = $_POST['dogtar'];
$sifre = $_POST['sifre'];

$telefon_no = preg_replace('/(\d{4})(\d{3})(\d{2})(\d{2})/', '$1 $2 $3 $4', $telefon_no);

$sql_kullanici = "INSERT INTO kullanicilar (tc_no, email, sifre, hasta_isimsoyisim, hasta_cinsiyet, hasta_telefon, hasta_dog_tar) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";  
$res1 = sqlsrv_query($conn, $sql_kullanici, array($tc_no, $email, $sifre, $isimsoyisim, $cinsiyet, $telefon_no, $dogtar));

$sql_hasta = "INSERT INTO hastalar (tc_no, hasta_isimsoyisim, hasta_cinsiyet, hasta_telefon, hasta_dog_tar) 
              VALUES (?, ?, ?, ?, ?)";
$res2 = sqlsrv_query($conn, $sql_hasta, array($tc_no, $isimsoyisim, $cinsiyet, $telefon_no, $dogtar));

if ($res1) {
    if ($res2) {
        header("Location: girisyap.html");
        exit;
    } else {
        echo "<script>alert('Hastalar tablosuna veri eklenirken bir hata oluştu.');</script>";
    }
} else {
    echo "<script>alert('Kullanıcılar tablosuna veri eklenirken bir hata oluştu.');</script>";
}

sqlsrv_close($conn);
?>