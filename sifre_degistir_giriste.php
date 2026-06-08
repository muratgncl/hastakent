<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
require 'PHPMailer/Exception.php';
include('baglanti.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $kod = rand(100000, 999999);

    $sorgu = sqlsrv_query($conn, "SELECT * FROM kullanicilar WHERE email = ?", array($email), array("Scrollable" => SQLSRV_CURSOR_KEYSET));
    
    if ($sorgu && sqlsrv_has_rows($sorgu)) {
        sqlsrv_query($conn, "INSERT INTO sifre_sifirlama_kodlari (email, kod, zaman) VALUES (?, ?, GETDATE())", array($email, $kod));

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'hastakenthastanesi@gmail.com'; 
            $mail->Password   = 'ifpe nnxo gdrx zdcc'; 
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom('hastakenthastanesi@gmail.com', 'Hastakent Hastanesi');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Sifre Yenileme Kodu';
            $mail->Body    = "<p>Şifre Yenileme kodunuz: <strong>$kod</strong></p>";

            if ($mail->send()) {
                header("Location: kod_dogrula.php?email=" . urlencode($email));
                exit;
            }
        } catch (Exception $e) {
            echo "Mail gönderilemedi. Hata: {$mail->ErrorInfo}";
        }
    } else {
        echo "<script>alert('Bu E-Posta adresine ait bir kullanıcı bulunamadı.'); window.history.back();</script>";
    }
}
sqlsrv_close($conn);
?>