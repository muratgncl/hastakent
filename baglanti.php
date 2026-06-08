<?php
// MSSQL Sunucu Ayarları
$serverName = "DESKTOP-K3VNJNC"; // MSSQL instance adın (örn: "localhost\SQLEXPRESS")
$connectionOptions = array(
    "Database" => "hastakent", // yettipol -> hastakent
    "Uid" => "sa",             // MSSQL kullanıcı adın
    "PWD" => "SeninSifren123!", // MSSQL şifren
    "CharacterSet" => "UTF-8"
);

// Bağlantıyı Başlat
$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>
