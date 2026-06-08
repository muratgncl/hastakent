const fs = require('fs');
const path = require('path');

// 1. TAMAMEN MSSQL'E UYARLANMIŞ KRİTİK ARKA PLAN DOSYALARI
const KRITIK_DOSYALAR = {
    'baglanti.php': `<?php
$serverName = "DESKTOP-K3VNJNC"; // MSSQL sunucu adın
$connectionOptions = array(
    "Database" => "hastakent",
    "Uid" => "",
    "PWD" => "", // LÜTFEN KENDİ MSSQL ŞİFRENİ BURAYA YAZ
    "CharacterSet" => "UTF-8"
);
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) { die(print_r(sqlsrv_errors(), true)); }
?>`,

    'girisyap.php': `<?php
include('baglanti.php');
session_start();
$tcno = $_POST['tcno']; $sifre = $_POST['sifre'];
$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($tcno));
if (sqlsrv_has_rows($result)) {
    $user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    if ($sifre === $user['sifre']) {
        $_SESSION['user_id'] = $user['tc_no'];
        $_SESSION['rol'] = $user['rol'];
        if ($user['rol'] === 'doktor') header("Location: doktoranasayfa.php");
        else if ($user['rol'] === 'teknisyen') header("Location: teknisyenanasayfa.php");
        else header("Location: hastakentonline.php");
        exit();
    } else { echo "<script>alert('Yanlış şifre!'); window.history.back();</script>"; }
} else { echo "<script>alert('Kayıt bulunamadı!'); window.history.back();</script>"; }
sqlsrv_close($conn);
?>`,

    'girissiz_randevu_kaydet.php': `<?php
session_start(); include('baglanti.php');
$ktcno = $_POST['tc_no']; $kisimsoyisim = $_POST['isimsoyisim']; $kcinsiyet = $_POST['cinsiyet'];
$ktelefon_no = $_POST['telefon_no']; $kdogtar = $_POST['dogtar']; $doktor_id = $_POST['doktor'];
$hastane_id = $_POST['hastane']; $bolum_id = $_POST['bolum']; $gun = $_POST['gun'];
if (!isset($_POST['saat'])) { echo "<script>alert('Saat seçin.'); window.location.href = 'girissizrandevu.php';</script>"; exit; }
$saat = $_POST['saat'];

$kontrol = sqlsrv_query($conn, "SELECT tc_no FROM hastalar WHERE tc_no = ?", array($ktcno));
if (!sqlsrv_has_rows($kontrol)) {
    sqlsrv_query($conn, "INSERT INTO hastalar (tc_no, hasta_isimsoyisim, hasta_cinsiyet, hasta_telefon, hasta_dog_tar) VALUES (?, ?, ?, ?, ?)", array($ktcno, $kisimsoyisim, $kcinsiyet, $ktelefon_no, $kdogtar));
}
if (sqlsrv_query($conn, "INSERT INTO randevular (tc_no, doktor_id, hastane_id, bolum_id, randevu_tarih, randevu_saat, randevu_turu, randevu_durumu) VALUES (?, ?, ?, ?, ?, ?, 'hastane', 'aktif')", array($ktcno, $doktor_id, $hastane_id, $bolum_id, $gun, $saat))) {
    echo "<script>alert('Randevu başarıyla kaydedildi!'); window.location.href = 'girisyap.html';</script>";
}
sqlsrv_close($conn);
?>`,

    'girissiz_goruntulu_kaydet.php': `<?php
session_start(); include('baglanti.php');
$ktcno = $_POST['tc_no']; $kisimsoyisim = $_POST['isimsoyisim']; $kcinsiyet = $_POST['cinsiyet'];
$ktelefon_no = $_POST['telefon_no']; $kdogtar = $_POST['dogtar']; $doktor_id = $_POST['doktor'];
$hastane_id = $_POST['hastane']; $bolum_id = $_POST['bolum']; $gun = $_POST['gun'];
if (!isset($_POST['saat'])) { echo "<script>alert('Saat seçin.'); window.location.href = 'girissizgoruntulu.php';</script>"; exit; }
$saat = $_POST['saat'];

$kontrol = sqlsrv_query($conn, "SELECT tc_no FROM hastalar WHERE tc_no = ?", array($ktcno));
if (!sqlsrv_has_rows($kontrol)) {
    sqlsrv_query($conn, "INSERT INTO hastalar (tc_no, hasta_isimsoyisim, hasta_cinsiyet, hasta_telefon, hasta_dog_tar) VALUES (?, ?, ?, ?, ?)", array($ktcno, $kisimsoyisim, $kcinsiyet, $ktelefon_no, $kdogtar));
}
if (sqlsrv_query($conn, "INSERT INTO randevular (tc_no, doktor_id, hastane_id, bolum_id, randevu_tarih, randevu_saat, randevu_turu, randevu_durumu) VALUES (?, ?, ?, ?, ?, ?, 'online', 'aktif')", array($ktcno, $doktor_id, $hastane_id, $bolum_id, $gun, $saat))) {
    echo "<script>alert('Randevu başarıyla kaydedildi!'); window.location.href = 'girisyap.html';</script>";
}
sqlsrv_close($conn);
?>`,

    'hastalik_ekle.php': `<?php
session_start(); include('baglanti.php');
$doktortc = $_SESSION['user_id'] ?? null;
$res = sqlsrv_query($conn, "SELECT doktor_id FROM doktorlar WHERE tc_no = ?", array($doktortc));
$doktor = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);
$doktorid = $doktor['doktor_id'];

$hastatc = $_POST['tc_no']; $tarih = $_POST['tarih']; $saat = $_POST['saat'];
$hastaliklar = $_POST['hastalik']; $aciklamalar = $_POST['hastalikAciklama'];

$check = sqlsrv_query($conn, "SELECT tc_no FROM hastalar WHERE tc_no = ?", array($hastatc));
if (!sqlsrv_has_rows($check)) { echo "Hastanın TC numarası bulunamadı!"; exit; }

for ($i = 0; $i < count($hastaliklar); $i++) {
    $aciklama = is_array($aciklamalar) ? $aciklamalar[$i] : $aciklamalar;
    sqlsrv_query($conn, "INSERT INTO hastaliklar (tc_no, doktor_id, hastalik_adi, hastalik_aciklama, teshis_tarihi) VALUES (?, ?, ?, ?, ?)", array($hastatc, $doktorid, $hastaliklar[$i], $aciklama, $tarih));
}
echo "Hastalık başarıyla kaydedildi."; sqlsrv_close($conn);
?>`,

    'gun_getir.php': `<?php
include('baglanti.php'); header('Content-Type: application/json; charset=utf-8');
if (!isset($_GET['doktor_id'])) { echo json_encode(['error' => 'doktor_id eksik']); exit; }
$doktorID = (int) $_GET['doktor_id'];
$sonuc = sqlsrv_query($conn, "SELECT * FROM randevular WHERE doktor_id = ?", array($doktorID));
$randevular = [];
if ($sonuc) {
    while ($satir = sqlsrv_fetch_array($sonuc, SQLSRV_FETCH_ASSOC)) {
        $randevular[] = [
            'randevu_id' => $satir['randevu_id'],
            'randevu_tarih' => is_object($satir['randevu_tarih']) ? $satir['randevu_tarih']->format('Y-m-d') : $satir['randevu_tarih'],
            'randevu_saat' => is_object($satir['randevu_saat']) ? $satir['randevu_saat']->format('H:i:s') : $satir['randevu_saat'],
            'bolum_id' => $satir['bolum_id'], 'hastane_id' => $satir['hastane_id'], 'doktor_id' => $satir['doktor_id'], 'randevu_durumu' => $satir['randevu_durumu']
        ];
    }
    echo json_encode($randevular);
} else { echo json_encode(['error' => 'Sorgu hatası.']); }
?>`,

    'bolum_getir.php': `<?php include('baglanti.php'); 
$hastaneID = $_GET['hastane_id']; 
$sonuc = sqlsrv_query($conn, "SELECT * FROM bolumler WHERE hastane_id = ?", array($hastaneID));
if ($sonuc) { while ($satir = sqlsrv_fetch_array($sonuc, SQLSRV_FETCH_ASSOC)) { echo "<option value='{$satir['bolum_id']}'>{$satir['bolum_isim']}</option>"; } }
?>`,

    'hastane_getir.php': `<?php include('baglanti.php'); 
$sonuc = sqlsrv_query($conn, "SELECT * FROM hastaneler");
if ($sonuc) { while ($satir = sqlsrv_fetch_array($sonuc, SQLSRV_FETCH_ASSOC)) { echo "<option value='{$satir['hastane_id']}'>{$satir['hastane_isim']}</option>"; } }
?>`,

    'doktor_getir.php': `<?php include('baglanti.php');
$bolumID = $_GET['bolum_id'];
$result = sqlsrv_query($conn, "SELECT d.doktor_id, d.doktor_isim, f.fotograf FROM doktorlar d LEFT JOIN fotograflar f ON d.doktor_id = f.doktor_id WHERE d.bolum_id = ?", array($bolumID));
if ($result) {
    while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
        $foto = !empty($row['fotograf']) ? $row['fotograf'] : 'default.jpg';
        echo "<div class='doctor-card'><img src='img/$foto' class='doctor-photo'><div class='doctor-name'>{$row['doktor_isim']}</div><input type='radio' name='secili_doktor' value='{$row['doktor_id']}' class='radio-btn radio-visible'></div>";
    }
}
?>`,

    'cikisyap.php': `<?php session_start(); session_unset(); session_destroy(); header("Location: girisyap.html"); exit(); ?>`
};

function processDirectory(dir) {
    const files = fs.readdirSync(dir);
    
    files.forEach(file => {
        const fullPath = path.join(dir, file);
        
        if (fs.statSync(fullPath).isDirectory()) {
            processDirectory(fullPath); 
        } else if (file.endsWith('.php') || file.endsWith('.html')) {
            let content = fs.readFileSync(fullPath, 'utf8');
            let original = content;

            // 2. Marka Değişikliği ve Yönlendirmelerin Güncellenmesi
            content = content.replace(/YETTİPOL/g, 'HASTAKENT');
            content = content.replace(/Yettipol/g, 'Hastakent');
            content = content.replace(/yettipol/g, 'hastakent');
            content = content.replace(/yettipolonline\.php/g, 'hastakentonline.php');

            // 3. Kritik dosya ise doğrudan sıfırdan bizim yazdığımızı üstüne yaz
            if (KRITIK_DOSYALAR[file]) {
                content = KRITIK_DOSYALAR[file];
            } 
            // 4. Diğer arayüzlü (HTML barındıran) PHP dosyaları için Regex Dönüşümü
            else if (file.endsWith('.php')) {
                
                // A. Hazırlanmış ve verisi çekilmiş PDO/MySQL -> MSSQL Regex Yapısı
                content = content.replace(
                    /\$(\w+)\s*=\s*\$conn->prepare\((.*?)\);\s*\$\1->bind_param\(".*?",\s*(.*?)\);\s*\$\1->execute\(\);\s*\$(\w+)\s*=\s*\$\1->get_result\(\);/gs,
                    '$$4 = sqlsrv_query($conn, $2, array($3));'
                );
                
                // B. Sadece execute edilen Update/Insert blokları
                content = content.replace(
                    /\$(\w+)\s*=\s*\$conn->prepare\((.*?)\);\s*\$\1->bind_param\(".*?",\s*(.*?)\);\s*\$\1->execute\(\);/gs,
                    'sqlsrv_query($conn, $2, array($3));'
                );

                // C. Basit $conn->query() sorgularını çevir
                content = content.replace(/\$conn->query\((.*?)\)/g, 'sqlsrv_query($conn, $1)');
                
                // D. fetch_assoc()
                content = content.replace(/(\$\w+)->fetch_assoc\(\)/g, 'sqlsrv_fetch_array($1, SQLSRV_FETCH_ASSOC)');
                
                // E. Kayıt Var mı? (num_rows)
                content = content.replace(/(\$\w+)->num_rows\s*>\s*0/g, 'sqlsrv_has_rows($1)');
                content = content.replace(/(\$\w+)->num_rows\s*==\s*0/g, '!sqlsrv_has_rows($1)');
                
                // F. Bağlantı kapatma ve hata yönetimi
                content = content.replace(/\$conn->close\(\)/g, 'sqlsrv_close($conn)');
                content = content.replace(/\$conn->error/g, 'print_r(sqlsrv_errors(), true)');
            }

            if (content !== original || KRITIK_DOSYALAR[file]) {
                fs.writeFileSync(fullPath, content, 'utf8');
                console.log(`✅ MSSQL ve Marka Güncellendi: ${file}`);
            }
            
            // Yettipolonline isimli dosyayı hastakentonline olarak değiştir
            if (file === 'yettipolonline.php') {
                fs.renameSync(fullPath, path.join(dir, 'hastakentonline.php'));
                console.log(`🔄 İsim Değiştirildi: yettipolonline.php -> hastakentonline.php`);
            }
        }
    });
}

console.log("🚀 Dönüşüm Başlıyor...");
processDirectory(__dirname);
console.log("🎉 Bütün dosyalar başarıyla MSSQL'e ve Hastakent markasına dönüştürüldü!");