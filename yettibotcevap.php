<?php
session_start();
include 'baglanti.php';

$mesaj = isset($_POST['mesaj']) ? mb_strtolower(trim($_POST['mesaj']), 'UTF-8') : '';
$hastaTc = isset($_POST['tc_no']) ? $_POST['tc_no'] : '';

if (!$mesaj || !$hastaTc) {
    echo 'Mesaj veya kullanıcı bilgisi eksik.';
    exit;
}

if (!isset($_SESSION['son_mesaj'])) {
    $_SESSION['son_mesaj'] = '';
}

function kelimeVarMi($kelime, $cumle) {
    return mb_strpos($cumle, $kelime, 0, 'UTF-8') !== false;
}

if (kelimeVarMi('randevu', $mesaj) && kelimeVarMi('kaçta', $mesaj)) {
    $sql = "SELECT TOP 1 d.doktor_isim, r.randevu_saat 
            FROM randevular r 
            JOIN doktorlar d ON r.doktor_id = d.doktor_id 
            WHERE r.tc_no = ? AND r.randevu_tarih = CONVERT(date, GETDATE()) AND r.randevu_durumu = 'aktif'";
    $stmt = sqlsrv_query($conn, $sql, array($hastaTc));
    $randevu = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if ($randevu) {
        $saat_format = is_object($randevu['randevu_saat']) ? $randevu['randevu_saat']->format('H:i') : date('H:i', strtotime($randevu['randevu_saat']));
        echo 'Saat ' . $saat_format . '’te Dr. ' . htmlspecialchars($randevu['doktor_isim']) . ' ile randevunuz var.';
    } else {
        echo 'Bugün için aktif randevunuz bulunmamaktadır.';
    }
}

elseif (kelimeVarMi('iptal', $mesaj)) {
    echo 'Randevunuzu iptal etmek için <a href="hastakentonline.php">buraya tıklayarak</a> randevular bölümüne gidebilirsiniz.';
}

elseif (kelimeVarMi('reçete', $mesaj) || kelimeVarMi('ilaçlarım', $mesaj)) {
    $sql = "SELECT ilac_adi, dozaj, kullanım_sıklığı FROM receteler WHERE tc_no = ?";
    $stmt = sqlsrv_query($conn, $sql, array($hastaTc));

    if (sqlsrv_has_rows($stmt)) {
        echo "Reçeteleriniz:<br>";
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            echo "- " . htmlspecialchars($row['ilac_adi']) . " / " . $row['dozaj'] . " (" . $row['kullanım_sıklığı'] . ")<br>";
        }
    } else {
        echo "Kayıtlı reçeteniz bulunmamaktadır.";
    }
}

elseif (kelimeVarMi('geçmiş', $mesaj) && kelimeVarMi('hastalık', $mesaj)) {
    $sql = "SELECT hastalik_adi, teshis_tarihi FROM hastaliklar WHERE tc_no = ?";
    $stmt = sqlsrv_query($conn, $sql, array($hastaTc));

    if (sqlsrv_has_rows($stmt)) {
        echo "Hastalık geçmişiniz:<br>";
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $tarih_format = is_object($row['teshis_tarihi']) ? $row['teshis_tarihi']->format('Y-m-d') : $row['teshis_tarihi'];
            echo "- " . htmlspecialchars($row['hastalik_adi']) . " (" . $tarih_format . ")<br>";
        }
    } else {
        echo "Hastalık geçmişiniz bulunmuyor.";
    }
}

elseif (kelimeVarMi('tahlil', $mesaj) && kelimeVarMi('yapıldı', $mesaj)) {
    $sql = "SELECT tahlil_turu, istek_tarihi FROM tahliller WHERE tc_no = ?";
    $stmt = sqlsrv_query($conn, $sql, array($hastaTc));

    if (sqlsrv_has_rows($stmt)) {
        echo "Yapılan tahliller:<br>";
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $tarih_format = is_object($row['istek_tarihi']) ? $row['istek_tarihi']->format('Y-m-d H:i') : date('Y-m-d H:i', strtotime($row['istek_tarihi']));
            echo "- " . htmlspecialchars($row['tahlil_turu']) . " (" . $tarih_format . ")<br>";
        }
    } else {
        echo "Herhangi bir tahlil isteği bulunmuyor.";
    }
}

elseif (kelimeVarMi('hangi hastane', $mesaj) || kelimeVarMi('nereye', $mesaj)) {
    $sql = "SELECT TOP 1 h.hastane_isim, h.hastane_ilce FROM randevular r 
            JOIN hastaneler h ON r.hastane_id = h.hastane_id 
            WHERE r.tc_no = ? ORDER BY r.randevu_tarih DESC";
    $stmt = sqlsrv_query($conn, $sql, array($hastaTc));
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if ($row) {
        echo "Son randevunuz: " . htmlspecialchars($row['hastane_isim']) . " (" . $row['hastane_ilce'] . ")";
    } else {
        echo "Daha önce herhangi bir hastaneye randevunuz olmamış.";
    }
}

elseif (kelimeVarMi('merhaba', $mesaj) || kelimeVarMi('selam', $mesaj)) {
    echo 'Merhaba! Sana nasıl yardımcı olabilirim? 👩‍⚕️ Yazabileceğin şeylerden bazıları: reçetelerim, randevu kaçta, hastalık geçmişi, tahlil yapıldı mı...';
}

elseif (kelimeVarMi('neler yapabilirsin', $mesaj)) {
    echo "Ben Hastabot! Yapabileceklerim:<br>
    🕒 Randevu saatlerini söyleyebilirim<br>
    ❌ Randevu iptal işlemini başlatabilirim<br>
    💊 Reçetelerini gösterebilirim<br>
    🦠 Hastalık geçmişini listelerim<br>
    🧪 Tahlil bilgilerini sunabilirim<br>
    🏥 Randevulu hastaneyi söyleyebilirim<br>
    🔜 Daha fazlası yolda! :)";
}

else {
    if (!isset($_SESSION['yettibot_adim'])) {
        $_SESSION['yettibot_adim'] = 0;
        $_SESSION['randevu_verisi'] = [];
    }

    if ($_SESSION['yettibot_adim'] == 0 && kelimeVarMi('randevu', $mesaj) && kelimeVarMi('almak', $mesaj)) {
        $_SESSION['yettibot_adim'] = 1;
        echo "🩺 Hangi branş için randevu almak istersin? (örn: Kardiyoloji, Genel Cerrahi, Dahiliye)";
    }

    elseif ($_SESSION['yettibot_adim'] == 1) {
        $_SESSION['randevu_verisi']['brans'] = ucfirst($mesaj);
        $_SESSION['yettibot_adim'] = 2;
        echo "🏥 Hangi ilçedeki hastaneyi tercih edersin? (örn: Bayrampaşa, Sarıyer, Tuzla)";
    }

    elseif ($_SESSION['yettibot_adim'] == 2) {
        $tur = strtolower(trim($mesaj));
        if ($tur !== 'online' && $tur !== 'hastane') {
            echo "Lütfen sadece 'Online' ya da 'Hastane' yaz.";
        } else {
            $_SESSION['randevu_verisi']['tur'] = ucfirst($tur);
            $_SESSION['yettibot_adim'] = 3;
            echo "📅 Randevu almak istediğin tarihi yaz (örn: 2026-06-05)";
        }
    }

    elseif ($_SESSION['yettibot_adim'] == 3) {
        $tarih = trim($mesaj);
        $tarihZaman = strtotime($tarih);
        if (!$tarihZaman) {
            echo "Lütfen geçerli bir tarih yaz (örn: 2026-06-05).";
        } else {
            $gun = date('N', $tarihZaman); 
            $tur = strtolower($_SESSION['randevu_verisi']['tur']);

            if ($tur == 'hastane' && ($gun < 1 || $gun > 5)) {
                echo "Hastane randevuları sadece hafta içi Pazartesi-Cuma arasında alınabilir. Başka tarih gir.";
            } elseif ($tur == 'online' && $gun != 6) {
                echo "Online randevular sadece Cumartesi alınabilir. Başka tarih gir.";
            } else {
                $_SESSION['randevu_verisi']['tarih'] = $tarih;
                $_SESSION['yettibot_adim'] = 4;
                echo "⏰ Saat kaçta randevu almak istersin? (09:00, 10:00, 11:00, 13:00, 14:00, 15:00, 16:00, 17:00)";
            }
        }
    }

    elseif ($_SESSION['yettibot_adim'] == 4) {
        $saat = trim($mesaj);
        $izinliSaatler = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
        if (!in_array($saat, $izinliSaatler)) {
            echo "Lütfen aşağıdaki saatlerden birini seç: " . implode(', ', $izinliSaatler);
        } else {
            $_SESSION['randevu_verisi']['saat'] = $saat;
            $_SESSION['yettibot_adim'] = 5;
            echo "🏥 Hangi ilçedeki hastaneyi tercih edersin? (örn: Kadıköy, Üsküdar, Beşiktaş)";
        }
    }

    elseif ($_SESSION['yettibot_adim'] == 5) {
        $tur = ucfirst(strtolower($mesaj));
        if ($tur !== 'Online' && $tur !== 'Hastane') {
            echo "Lütfen sadece 'Online' ya da 'Hastane' yaz.";
        } else {
            $_SESSION['randevu_verisi']['tur'] = $tur;
            $veri = $_SESSION['randevu_verisi'];

            $sql = "SELECT TOP 1 d.doktor_id, d.doktor_isim, d.bolum_id, h.hastane_id
                    FROM doktorlar d
                    JOIN hastaneler h ON d.hastane_id = h.hastane_id
                    JOIN bolumler b ON d.bolum_id = b.bolum_id
                    WHERE b.bolum_isim = ? AND h.hastane_ilce = ?";
            $stmt = sqlsrv_query($conn, $sql, array($veri['brans'], $veri['ilce']));
            $doktor = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

            if ($doktor) {
                $ekle = "INSERT INTO randevular (tc_no, doktor_id, hastane_id, bolum_id, randevu_tarih, randevu_saat, randevu_turu, randevu_durumu) VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif')";
                sqlsrv_query($conn, $ekle, array($hastaTc, $doktor['doktor_id'], $doktor['hastane_id'], $doktor['bolum_id'], $veri['tarih'], $veri['saat'], $veri['tur']));

                echo "✅ Randevun oluşturuldu!<br>
                🧑‍⚕️ Dr. " . $doktor['doktor_isim'] . "<br>
                📍 İlçe: " . $veri['ilce'] . "<br>
                📅 Tarih: " . $veri['tarih'] . " ⏰ Saat: " . $veri['saat'] . "<br>
                Tür: " . $veri['tur'];
            } else {
                echo "❌ Uygun doktor veya hastane bulunamadı.";
            }

            $_SESSION['yettibot_adim'] = 0;
            $_SESSION['randevu_verisi'] = [];
        }
    }

    else {
        echo 'Üzgünüm, bu mesajı anlayamadım. 🧠 Bana "neler yapabilirsin" yazarak komutları görebilirsin.';
    }
}

$_SESSION['son_mesaj'] = $mesaj;
sqlsrv_close($conn);
?>