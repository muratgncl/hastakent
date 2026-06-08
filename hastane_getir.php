<?php
include('baglanti.php');

$sonuc = sqlsrv_query($conn, "SELECT * FROM hastaneler");

if($sonuc) {
    while ($satir = sqlsrv_fetch_array($sonuc, SQLSRV_FETCH_ASSOC)) {
        echo "<option name='hastane' value='{$satir['hastane_id']}'>{$satir['hastane_isim']}</option>";
    }
}
?>