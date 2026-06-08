<?php
include('baglanti.php');
session_start();

$user_id = $_SESSION['user_id'];  

$sql = "SELECT d.doktor_id, d.doktor_isim, d.tc_no, d.bolum_id, b.bolum_isim, d.hastane_id, h.hastane_isim, 
               k.hasta_isimsoyisim, k.hasta_cinsiyet, k.hasta_dog_tar, k.hasta_telefon, k.email
        FROM doktorlar d
        JOIN bolumler b ON d.bolum_id = b.bolum_id
        JOIN hastaneler h ON d.hastane_id = h.hastane_id
        JOIN kullanicilar k ON d.tc_no = k.tc_no
        WHERE d.tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

$ad_soyad = $user['hasta_isimsoyisim'];
$ad_soyad = str_replace(array('Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'), array('O', 'U', 'S', 'C', 'I', 'G', 'i'), $ad_soyad);
$ad_soyad = strtoupper($ad_soyad); 
$harfler = explode(" ", $ad_soyad); 
$ilk_harfler = (isset($harfler[0][0]) ? $harfler[0][0] : '') . (isset($harfler[1][0]) ? $harfler[1][0] : '');

$bugun = date("Y-m-d");

$hasta_tc = $_GET['tc_no'];
$randevu_tarih = $_GET['tarih'];
$randevu_saat = $_GET['saat'];

$sqlHasta = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$resultHasta = sqlsrv_query($conn, $sqlHasta, array($hasta_tc));
$hasta = sqlsrv_fetch_array($resultHasta, SQLSRV_FETCH_ASSOC);

$hasta_adsoyad = str_replace(['Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'], ['O', 'U', 'S', 'C', 'I', 'G', 'i'], strtoupper($hasta['hasta_isimsoyisim']));
$hasta_harfler = explode(" ", $hasta_adsoyad);
$hasta_ilk_harfler = (isset($hasta_harfler[0][0]) ? $hasta_harfler[0][0] : '') . (isset($hasta_harfler[1][0]) ? $hasta_harfler[1][0] : '');

function turkceTarih($date) {
    $aylar = array("01" => "Ocak", "02" => "Şubat", "03" => "Mart", "04" => "Nisan", "05" => "Mayıs", "06" => "Haziran", "07" => "Temmuz", "08" => "Ağustos", "09" => "Eylül", "10" => "Ekim", "11" => "Kasım", "12" => "Aralık");
    $time = is_object($date) ? $date->format('Y-m-d') : $date;
    $gun = date("d", strtotime($time));
    $ay = date("m", strtotime($time));
    $yil = date("Y", strtotime($time));
    return "$gun $aylar[$ay] $yil"; 
}

$hastalik_query = "SELECT * FROM hastaliklar WHERE tc_no = ? ORDER BY hastalik_id DESC";
$hastalik_result = sqlsrv_query($conn, $hastalik_query, array($hasta_tc));

$recete_query = "SELECT * FROM receteler WHERE tc_no = ? ORDER BY recete_id DESC";
$recete_result = sqlsrv_query($conn, $recete_query, array($hasta_tc));

$tahlil_sorgu = "SELECT * FROM tahliller WHERE tc_no = ? ORDER BY istek_tarihi DESC";
$tahlil_result = sqlsrv_query($conn, $tahlil_sorgu, array($hasta_tc));

$sql2 = "SELECT hasta_isimsoyisim, hasta_dog_tar, hasta_cinsiyet FROM hastalar WHERE tc_no = ?";
$result2 = sqlsrv_query($conn, $sql2, array($hasta_tc));
$hastabilgi = sqlsrv_fetch_array($result2, SQLSRV_FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HASTAKENT ONLINE</title>
    <link rel="icon" type="image/x-icon" href="img/logo.jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="styleonline.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="baslikIsim">
                <img src="img/logo.jpg" alt="logo">
                <h2>HASTAKENT ONLINE</h2>
            </div>
            <div class="headericerik">
                <div class="header-fotograf"><?php echo $ilk_harfler; ?></div>
                <li class="acilirMenu">
                    <div class="header-isim"><i class="fa-solid fa-chevron-down"></i><a href="" id="username"><?php echo $user['hasta_isimsoyisim']; ?></a></div>
                    <div class="acilirIcerik">
                        <div class="acilirListe">
                            <div class="acilirEleman"><p id="changePasswordBtn">Şifre Değiştir</p><hr></div>
                            <div class="acilirEleman"><p><a href="girisyap.html" style="color: rgb(149, 7, 7);">Çıkış Yap</a></p><hr></div>
                        </div>
                    </div>
                </li>
            </div>
            <div class="menuButonlar">
                <a class="button-link" href="doktoranasayfa.php">Bugünün<br>Randevuları</a>
                <a class="button-link" href="gelecekrandevular.php">Gelecek<br>Randevular</a>
            </div>
        </header>

        <div class="icerik">
            <div class="solmenu">
                <div class="profilbaslik">HASTANIN BİLGİLERİ</div>
                <div class="profilfotograf"><div class="pp"><?php echo $hasta_ilk_harfler; ?></div></div>
                <div class="profilisim" id="username"><?= $hasta['hasta_isimsoyisim']; ?></div>
                <div class="profilbilgiler"><div class="bilgiismi">TC Kimlik No:</div><div class="bilgiicerik"><?= $hasta['tc_no']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Doğum Tarihi:</div><div class="bilgiicerik"><?= turkceTarih($hasta['hasta_dog_tar']) ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Cinsiyet:</div><div class="bilgiicerik"><?= $hasta['hasta_cinsiyet']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">E-Posta:</div><div class="bilgiicerik"><?= $hasta['email']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Telefon No:</div><div class="bilgiicerik"><?= $hasta['hasta_telefon']; ?></div></div>
                <div class="altbolge">
                    <a class="button-link" href="girisyap.html">Çıkış Yap</a>
                    <a class="button-link" href="index.html">Sitemizi Ziyaret Et</a>
                </div>
            </div>

            <div class="hayaletdiv2"></div>

            <div class="islemsayfasi">
                <div class="tahlilgir">
                    <div class="islembaslik">
                        <h3>Tahliller</h3>
                        <button onclick="openModalCustom('tahlilModal')"> + Tahlil </button>
                    </div>
                    <div class="islemicerik">
                        <div class="kutukategori">
                            <p>HASTA TC NO</p><p>İSİM SOYİSİM</p><p>KATEGORİ</p><p>TÜR</p><p>İSTEK TARİHİ</p><p>SONUÇ</p>
                        </div>
                        <div class="tahlil-listesi">
                            <?php if($tahlil_result): while ($tahlil = sqlsrv_fetch_array($tahlil_result, SQLSRV_FETCH_ASSOC)): ?>
                                <?php
                                $tahlil_id = $tahlil['id'];
                                
                                $kontrol_sql = "SELECT COUNT(*) AS sonuc_sayisi FROM tahlil_sonuclari WHERE tahlil_id = ?";
                                $kontrol_stmt = sqlsrv_query($conn, $kontrol_sql, array($tahlil_id));
                                $kontrol_data = sqlsrv_fetch_array($kontrol_stmt, SQLSRV_FETCH_ASSOC);
                                $sonuc_var = $kontrol_data['sonuc_sayisi'] > 0;

                                $rapor_sql = "SELECT COUNT(*) AS rapor_sayisi FROM goruntuleme_raporlari WHERE tahlil_id = ?";
                                $rapor_stmt = sqlsrv_query($conn, $rapor_sql, array($tahlil_id));
                                $rapor_data = sqlsrv_fetch_array($rapor_stmt, SQLSRV_FETCH_ASSOC);
                                $rapor_var = $rapor_data['rapor_sayisi'] > 0;

                                $buton_pasif = $sonuc_var || $rapor_var;
                                $hasta_tc = $tahlil['tc_no'];
                                $tahlil_turu_id = $tahlil['tahlil_turu']; 
                                
                                $istek_tarihi = is_object($tahlil['istek_tarihi']) ? $tahlil['istek_tarihi']->format('Y-m-d H:i') : date("d.m.Y H:i", strtotime($tahlil['istek_tarihi']));
                                ?>
                                <div class="tahlil-kart">
                                    <div class="tahlil-detay hasta-tc"><?= $tahlil['tc_no'] ?></div>
                                    <div class="tahlil-detay hasta-ad"><?= $hastabilgi['hasta_isimsoyisim'] ?? '-' ?></div>
                                    <div class="tahlil-detay kategori"><?= ucfirst($tahlil['tahlil_kategori']) ?></div>
                                    <div class="tahlil-detay tur"><?= $tahlil['tahlil_turu'] ?></div>
                                    <div class="tahlil-detay istek-tarihi"><?= $istek_tarihi ?></div>

                                    <div class="tahlil-islem">
                                        <?php if ($tahlil['tahlil_kategori'] == 'Görüntüleme'): ?>
                                            <?php if ($rapor_var): ?>
                                                <form action="gor_rapor.php" method="GET" target="_blank">
                                                    <input type="hidden" name="hasta_tc" value="<?= $hasta_tc ?>">
                                                    <input type="hidden" name="tahlil_id" value="<?= $tahlil_id ?>">
                                                    <input type="hidden" name="tahlil_turu_id" value="<?= $tahlil_turu_id ?>">
                                                    <button class="btn-sonuc-ekle" type="submit">Sonucu Gör</button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn-sonuc-ekle" disabled style="background: #ccc; cursor: not-allowed;">Sonuç Eklenmedi</button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if ($sonuc_var): ?>
                                                <form action="ref_rapor.php" method="GET" target="_blank">
                                                    <input type="hidden" name="hasta_tc" value="<?= $hasta_tc ?>">
                                                    <input type="hidden" name="tahlil_id" value="<?= $tahlil_id ?>">
                                                    <input type="hidden" name="tahlil_turu_id" value="<?= $tahlil_turu_id ?>">
                                                    <button class="btn-sonuc-ekle" type="submit">Sonucu Gör</button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn-sonuc-ekle" disabled style="background: #ccc; cursor: not-allowed;">Sonuç Eklenmedi</button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tahlilModal" class="custom-modal">
                <div class="modal-content2">
                    <span class="close" onclick="closeModalCustom('tahlilModal')">&times;</span>
                    <h2>Tahlil İste</h2>
                    <form id="tahlilForm" action="tahlil_iste.php" method="POST">
                        <input type="hidden" name="tc_no" value="<?= $hasta_tc ?>">
                        <div id="tahlil-container" style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 20px;">
                            <div class="tahlil-group">
                                <label>Kategori Seç:</label>
                                <select name="tahlil_kategori[]" onchange="tahlilSecenekleriGetir(this)" required>
                                    <option value="" disabled selected>Seç</option>
                                    <option value="kan">Kan Testleri</option>
                                    <option value="idrar">İdrar Testleri</option>
                                    <option value="görüntüleme">Görüntüleme</option>
                                </select>
                                <div id="tahlil-secenekleri" class="tahlil-secim-alani"></div>
                                <button type="button" class="remove-btn" onclick="removeTahlilGroup(this)" style="display:none;">Kaldır</button>
                            </div>
                        </div>
                        <div class="tahlilmodalbutonlar">
                            <button type="button" class="kaydetmebutonu" onclick="addTahlilGroup()">+ Yeni Tahlil Ekle</button>
                            <button type="submit" class="kaydetmebutonu">Kaydet</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="changePasswordModal" class="modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h2>Şifre Değiştir</h2>
                    <form action="sifre_degistir.php" method="POST">
                        <label for="eski_sifre">Eski Şifre:</label><input type="password" name="eski_sifre" required><br><br>
                        <label for="yeni_sifre">Yeni Şifre:</label><input type="password" name="yeni_sifre" required><br><br>
                        <label for="yeni_sifre_tekrar">Yeni Şifreyi Tekrar Girin:</label><input type="password" name="yeni_sifre_tekrar" required><br><br>
                        <button type="submit">Şifreyi Değiştir</button>
                    </form>
                </div>
            </div>

            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    const closeButtons = document.querySelectorAll(".close");
                    closeButtons.forEach(btn => { btn.onclick = function () { btn.closest(".modal, .custom-modal").style.display = "none"; }; });
                });
                function openModalCustom(id) { document.getElementById(id).style.display = "block"; }
                function closeModalCustom(modalId) {
                    const modal = document.getElementById(modalId); modal.style.display = "none";
                    const form = document.getElementById("tahlilForm"); form.reset();
                }
                window.addEventListener("click", function (event) {
                    if (event.target.classList.contains('custom-modal') || event.target.classList.contains('modal')) { event.target.style.display = "none"; }
                });
                function addTahlilGroup() {
                    const container = document.getElementById('tahlil-container'); const firstGroup = container.querySelector('.tahlil-group');
                    const newGroup = firstGroup.cloneNode(true);
                    newGroup.querySelector('select').value = ''; newGroup.querySelector('.tahlil-secim-alani').innerHTML = ''; newGroup.querySelector('.remove-btn').style.display = 'inline-block';
                    container.appendChild(newGroup);
                }
                function removeTahlilGroup(button) { button.parentElement.remove(); }
                function tahlilSecenekleriGetir(selectElem) {
                    const kategori = selectElem.value; const secenekAlani = selectElem.parentElement.querySelector('.tahlil-secim-alani');
                    const veriler = { "kan": ["Hemogram (Tam Kan Sayımı)", "Biyokimya", "Vitamin Testi", "Hormon Testi", "Kan Şekeri"], "idrar": ["Tam İdrar Tahlili", "İdrar Kültürü", "24 Saatlik İdrar"], "görüntüleme": ["Röntgen", "MR", "BT", "Ultrason"] };
                    secenekAlani.innerHTML = '';
                    if (!veriler[kategori]) return;
                    veriler[kategori].forEach(item => { secenekAlani.innerHTML += `<label><input type="checkbox" name="tahliller[${getIndex(selectElem)}][]" value="${item}"> ${item}</label><br>`; });
                }
                function getIndex(selectElem) {
                    const container = document.getElementById('tahlil-container'); const groups = container.querySelectorAll('.tahlil-group');
                    return Array.from(groups).indexOf(selectElem.parentElement);
                }
                document.addEventListener("DOMContentLoaded", function () {
                    const modal = document.getElementById("changePasswordModal"), btn = document.getElementById("changePasswordBtn");
                    btn.onclick = function () { modal.style.display = "block"; }
                });
                document.getElementById("tahlilForm").addEventListener("submit", function (e) {
                    e.preventDefault();
                    const form = this; const formData = new FormData(form);
                    const groups = document.querySelectorAll('.tahlil-group'); let valid = true;
                    groups.forEach(group => { const checked = group.querySelectorAll('input[type="checkbox"]:checked'); if (checked.length === 0) { valid = false; } });
                    if (!valid) { alert("Her tahlil grubu için en az bir seçenek seçmelisin!"); return; }
                    fetch("tahlil_iste.php", { method: "POST", body: formData })
                        .then(response => response.text())
                        .then(data => {
                            alert("Tahlil isteği başarıyla gönderildi!"); closeModalCustom('tahlilModal');
                            form.reset(); const removeBtns = document.querySelectorAll('.remove-btn'); removeBtns.forEach(btn => btn.closest('.tahlil-group').remove()); location.reload();
                        }).catch(error => { console.error("Hata:", error); alert("Bir hata oluştu. Lütfen tekrar deneyin."); });
                });
            </script>
        </div>
    </div>
    <script src="script.js"></script>
</body>
</html>
<?php sqlsrv_close($conn); ?>