<?php
include('baglanti.php');

$hastaneID = $_GET['hastane_id'];

$sql = "SELECT * FROM bolumler WHERE hastane_id = ?";
$sonuc = sqlsrv_query($conn, $sql, array($hastaneID));

if ($sonuc) {
    while ($satir = sqlsrv_fetch_array($sonuc, SQLSRV_FETCH_ASSOC)) {
        echo "<option value='{$satir['bolum_id']}'>{$satir['bolum_isim']}</option>";
    }
} else {
    echo "<option value=''>Sorgu hatası.</option>";
}
?>