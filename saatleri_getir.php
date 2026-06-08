<?php
include('baglanti.php');

if (isset($_POST['doktor']) && isset($_POST['tarih'])) {
    $doktor = $_POST['doktor'];
    $tarih = $_POST['tarih'];

    $sql = "SELECT saat FROM randevular WHERE doktor_adi = ? AND tarih = ?";
    $result = sqlsrv_query($conn, $sql, array($doktor, $tarih));

    $doluSaatler = [];
    if($result) {
        while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
            $doluSaatler[] = is_object($row['saat']) ? $row['saat']->format('H:i:s') : $row['saat'];
        }
    }
    echo json_encode($doluSaatler);
}
?>