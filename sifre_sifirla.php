<?php
include("baglanti.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $kod = $_POST['kod'];
    $yeniSifre = $_POST['yeni_sifre'];

    $sorgu = sqlsrv_query($conn, "SELECT TOP 1 * FROM sifre_sifirlama_kodlari WHERE email = ? AND kod = ? ORDER BY zaman DESC", array($email, $kod), array("Scrollable" => SQLSRV_CURSOR_KEYSET));
    
    if ($sorgu && sqlsrv_has_rows($sorgu)) {
        sqlsrv_query($conn, "UPDATE kullanicilar SET sifre = ? WHERE email = ?", array($yeniSifre, $email));
        sqlsrv_query($conn, "DELETE FROM sifre_sifirlama_kodlari WHERE email = ?", array($email));

        echo "✅ Şifreniz başarıyla değiştirildi. <a href='girisyap.html'>Giriş yap</a>";
    } else {
        echo "❌ Hatalı kod girdiniz. Lütfen kontrol edip tekrar deneyin.";
    }
}
sqlsrv_close($conn);
?>