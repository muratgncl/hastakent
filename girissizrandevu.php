<?php
session_start();
include('baglanti.php'); 

$saatler = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
$gunler = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
$aylar = [ '01'=>'Ocak', '02'=>'Şubat', '03'=>'Mart', '04'=>'Nisan', '05'=>'Mayıs', '06'=>'Haziran', '07'=>'Temmuz', '08'=>'Ağustos', '09'=>'Eylül', '10'=>'Ekim', '11'=>'Kasım', '12'=>'Aralık'];
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HASTAKENT ONLINE</title>
    <link rel="icon" type="image/x-icon" href="img/logo.jpg">
    <link rel="stylesheet" href="styleonline.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
    <div class="container">
        <header>
            <div class="baslikIsim">
                <img src="img/logo.jpg" alt="logo">
                <h2>HASTAKENT ONLINE</h2>
            </div>
            <div class="menuButonlar2">
                <a class="button-link" href="girissizgoruntulu.php">Görüntülü Görüşme<br>Randevusu Al</a>
                <a class="button-link" href="girisyap.html">Giriş Yap</a>
            </div>
        </header>
        <div class="icerik">
            <form action="girissiz_randevu_kaydet.php" method="POST" class="randevu-al-form2">
                <div class="randevu-al-container2">
                    <div class="hayaletdiv3"></div>
                    <div class="girissizrandevuform">
                        <div class="girissiz-baslik">Bilgilerinizi Giriniz</div>
                        <div class="girissizrand">
                            <label for="tc_no">TC Kimlik Numarası:</label>
                            <input type="text" id="tc_no" name="tc_no" required pattern="\d{11}" title="TC Kimlik Numarası 11 haneli olmalıdır">
                            <label for="isim">İsim Soyisim:</label>
                            <input type="text" id="isimsoyisim" name="isimsoyisim" required>
                            <label for="cinsiyet">Cinsiyet:</label>
                            <select id="cinsiyet" name="cinsiyet" required>
                                <option value="" disabled selected>Cinsiyet Seçiniz</option>
                                <option value="erkek">Erkek</option>
                                <option value="kadın">Kadın</option>
                            </select>
                            <label for="telefon_no">Telefon Numarası:</label>
                            <input type="text" id="telefon_no" name="telefon_no" required pattern="\d{11}" title="Telefon numarası 11 haneli olmalıdır">
                            <label for="dogtar">Doğum Tarihi:</label>
                            <input type="date" id="dogtar" name="dogtar" required>
                        </div>
                    </div>
                    <div class="randevu-al-kutusu2">
                        <div class="randevu-al-baslik">Hastane Randevusu Al</div>
                        <div class="randevu-al">
                            <p>Lütfen randevu almak istediğiniz hastane, bölüm ve doktor seçimini yapınız.</p>
                            <h3>Hastane Seçiniz:</h3>
                            <select id="hastane" class="custom-combo" name="hastane"><option value="" disabled selected hidden>Hastane seçiniz</option></select>
                            <h3>Bölüm Seçiniz:</h3>
                            <select id="bolum" class="custom-combo" name="bolum"><option value="" disabled selected hidden>Önceki adımı tamamlayınız.</option></select>
                            <h3>Doktor Seçiniz:</h3>
                            <div id="doktor" class="doctor-cards"><p>Önceki adımı tamamlayınız.</p></div>
                            <button class="temizlebuton" type="button" onclick="formuTemizle()">Temizle</button>
                        </div>
                    </div>
                    <div class="randevu-takvimi-kutusu2">
                        <div class="randevu-takvimi-baslik">Gün ve Saat Seçiniz</div>
                        <fieldset class="gunbuttonkutu">
                            <legend>Bir gün seçin:</legend>
                            <?php
                            $bugun = new DateTime();
                            $haftaBaslangic = new DateTime();
                            $haftaBaslangic->modify('last monday'); 
                            $haftaBitisi = clone $haftaBaslangic;
                            $haftaBitisi->modify('next sunday'); 
                            if ($bugun > $haftaBitisi) { $haftaBaslangic->modify('+1 week'); }

                            $gunler = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma']; 
                            $gunSayaci = 0;

                            for ($week = 0; $week < 3; $week++) {
                                echo "<div class='gun-grubu'>"; 
                                for ($i = 0; $i < 5; $i++) { 
                                    $gunTarihi = clone $haftaBaslangic;
                                    $gunTarihi->modify("+$week week +$i day"); 
                                    $gunIndex = (int) $gunTarihi->format('w');  
                                    if ($gunIndex == 0 || $gunIndex == 6) { continue; }

                                    $tarih = $gunTarihi->format('Y-m-d');
                                    $gün = $gunTarihi->format('d');
                                    $ay = $aylar[$gunTarihi->format('m')];
                                    $yil = $gunTarihi->format('Y');
                                    $gosterilecek = "$gün $ay $yil";

                                    if ($gunTarihi->format('Y-m-d') < $bugun->format('Y-m-d')) {
                                        echo "<input type='radio' name='gun' value='$tarih' id='$tarih' class='gun-radio' disabled>
                                              <label for='$tarih' class='gun-button' style='background-color: gray; cursor: not-allowed; opacity: 0.6;'>$gosterilecek {$gunler[$i]}</label><br>";
                                    } else {
                                        echo "<input type='radio' name='gun' value='$tarih' id='$tarih' class='gun-radio'>
                                              <label for='$tarih' class='gun-button'>$gosterilecek {$gunler[$i]}</label><br>";
                                    }
                                    $gunSayaci++;
                                    if ($gunSayaci % 5 === 0) { echo "</div><div class='gun-grubu'>"; }
                                }
                                echo "</div>"; 
                            }
                            ?>
                        </fieldset>
                        <fieldset class="saatbuttonkutu2">
                            <legend>Bir saat seçin:</legend>
                            <?php
                            $saatler = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
                            foreach ($saatler as $saat) {
                                echo "<input type='radio' name='saat' value='$saat' id='$saat' class='saat-radio hidden-radio'>
                                      <label for='$saat' class='saat-button'>$saat</label><br>";
                            }
                            ?>
                        </fieldset>
                        <div class="rndalbutonyeri">
                            <button class="randevu-onayla-button" type="submit" name="onayla">Onayla</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script>
        window.onload = function () {
            const getSelectedDoctorId = () => document.querySelector('input[name="secili_doktor"]:checked')?.value || "";
            fetch('hastane_getir.php').then(response => response.text()).then(data => { document.getElementById("hastane").innerHTML += data; });
            document.getElementById("hastane").addEventListener("change", function () {
                fetch('bolum_getir.php?hastane_id=' + this.value).then(response => response.text()).then(data => {
                    document.getElementById("bolum").innerHTML = '<option value="" disabled selected hidden>Bölüm seçiniz</option>' + data;
                    document.getElementById("doktor").innerHTML = '<p>Önceki adımı tamamlayınız.</p>';
                });
            });
            document.getElementById("bolum").addEventListener("change", function () {
                fetch('doktor_getir.php?bolum_id=' + this.value).then(response => response.text()).then(data => {
                    document.getElementById("doktor").innerHTML = data || '<p>Doktor bulunamadı.</p>';
                });
            });
            document.querySelectorAll('.gun-radio').forEach(gunRadio => {
                gunRadio.addEventListener("change", function () {
                    const secilenTarih = this.value, doktorID = getSelectedDoctorId(), hastaneID = document.getElementById("hastane").value, bolumID = document.getElementById("bolum").value;
                    if (!doktorID) { return; }
                    fetch('gun_getir.php?doktor_id=' + doktorID).then(response => response.json()).then(data => {
                        const saatler = document.querySelectorAll('.saat-radio');
                        saatler.forEach(saat => { saat.disabled = false; const label = document.querySelector(`label[for='${saat.id}']`); if (label) { label.style.backgroundColor = ''; label.style.cursor = ''; label.style.opacity = ''; } });
                        const simdi = new Date(), bugunStr = simdi.toISOString().split('T')[0];
                        if (secilenTarih === bugunStr) {
                            saatler.forEach(saat => {
                                const saatDegeri = saat.value, [saatH, dakika] = saatDegeri.split(':'), saatTarihi = new Date(secilenTarih);
                                saatTarihi.setHours(parseInt(saatH)); saatTarihi.setMinutes(parseInt(dakika)); saatTarihi.setSeconds(0);
                                if (saatTarihi <= simdi) {
                                    saat.disabled = true; const label = document.querySelector(`label[for='${saat.id}']`);
                                    if (label) { label.style.backgroundColor = 'gray'; label.style.cursor = 'not-allowed'; label.style.opacity = '0.6'; }
                                }
                            });
                        }
                        data.forEach(randevu => {
                            const randevuSaat = randevu.randevu_saat.substring(0, 5);
                            if (randevu.randevu_tarih === secilenTarih && randevu.doktor_id == doktorID && randevu.hastane_id === hastaneID && randevu.bolum_id === bolumID && (randevu.randevu_durumu === 'aktif' || randevu.randevu_durumu === 'geçmiş')) {
                                saatler.forEach(saat => {
                                    if (saat.value === randevuSaat) {
                                        saat.disabled = true; const label = document.querySelector(`label[for='${saat.id}']`);
                                        if (label) { label.style.backgroundColor = 'gray'; label.style.cursor = 'not-allowed'; label.style.opacity = '0.6'; }
                                    }
                                });
                            }
                        });
                    });
                });
            });
            document.getElementById("doktor").addEventListener("change", function (event) {
                if (!event.target.matches('input[name="secili_doktor"]')) { return; }
                const doktorID = getSelectedDoctorId(), hastaneID = document.getElementById("hastane").value, bolumID = document.getElementById("bolum").value;
                if (doktorID && hastaneID && bolumID) {
                    fetch('gun_getir.php?doktor_id=' + doktorID).then(response => response.json()).then(data => {
                        document.querySelectorAll('.gun-radio').forEach(gunBtn => {
                            const gunTarih = gunBtn.value, gununRandevulari = data.filter(r => r.randevu_tarih === gunTarih && r.doktor_id == doktorID && r.hastane_id === hastaneID && r.bolum_id === bolumID && (r.randevu_durumu === 'aktif' || r.randevu_durumu === 'geçmiş'));
                            const doluSaatler = [...new Set(gununRandevulari.map(r => r.randevu_saat.substring(0, 5)))];
                            if (doluSaatler.length >= 8) {
                                gunBtn.disabled = true; const gunLabel = document.querySelector(`label[for='${gunBtn.id}']`);
                                if (gunLabel) { gunLabel.style.backgroundColor = 'gray'; gunLabel.style.cursor = 'not-allowed'; gunLabel.style.opacity = '0.6'; }
                            }
                        });
                    });
                }
            });
            const today = new Date().toISOString().split('T')[0]; disablePastDays(today);
        }
        function disablePastDays(today) {
            document.querySelectorAll('.gun-radio').forEach(gunBtn => {
                if (gunBtn.value < today) {
                    gunBtn.disabled = true; const gunLabel = document.querySelector(`label[for='${gunBtn.id}']`);
                    if (gunLabel) { gunLabel.style.backgroundColor = 'gray'; gunLabel.style.cursor = 'not-allowed'; gunLabel.style.opacity = '0.6'; }
                }
            });
        }
        function formuTemizle() {
            document.getElementById("hastane").value = "";
            document.getElementById("bolum").innerHTML = '<option value="">Önceki adımı tamamlayınız.</option>';
            document.getElementById("doktor").innerHTML = '<p>Önceki adımı tamamlayınız.</p>';
        }
    </script>
    <script src="script.js"></script>
</body>
</html>
