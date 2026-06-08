<?php
include('baglanti.php');

// Veriyi bozmadan orijinal haliyle alıyoruz
$bolumID = $_GET['bolum_id'];

// ROW_NUMBER ile aynı isme sahip doktorları partition'a ayırıp sadece 1 tanesini (sira = 1) çekiyoruz
$query = "
    SELECT doktor_id, doktor_isim, fotograf
    FROM (
        SELECT d.doktor_id, d.doktor_isim, f.fotograf,
               ROW_NUMBER() OVER(PARTITION BY d.doktor_isim ORDER BY d.doktor_id ASC) as sira
        FROM doktorlar d
        LEFT JOIN fotograflar f ON d.doktor_id = f.doktor_id
        WHERE d.bolum_id = ?
    ) AS tekil_doktorlar
    WHERE sira = 1
";

$result = sqlsrv_query($conn, $query, array($bolumID));

if ($result) {
    while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
        $foto = !empty($row['fotograf']) ? $row['fotograf'] : 'defaultdoc.png';
        
        echo "<div class='doctor-card'>
                <img src='img/$foto' alt='" . htmlspecialchars($row['doktor_isim']) . "' class='doctor-photo'>
                <div class='doctor-name'>" . htmlspecialchars($row['doktor_isim']) . "</div>
                <input type='radio' name='secili_doktor' value='{$row['doktor_id']}' id='doktor_{$row['doktor_id']}' class='radio-btn radio-visible' required>
            </div>";
    }
} else {
    // Hata varsa ekrana detayını basar, böylece "Sorgu hatası"nın asıl sebebini anında görürüz
    $errors = sqlsrv_errors();
    echo "Sorgu hatası: " . (isset($errors[0]['message']) ? $errors[0]['message'] : 'Bilinmeyen hata');
}
?>
