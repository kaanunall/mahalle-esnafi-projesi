<?php
ob_start();

require_once 'baglan.php';
require_once 'fonksiyonlar.php'; 

// --- SİTELER ARASI İSTEK SAHTECİLİĞİ (CSRF) KONTROLÜ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("
        <div style='font-family:sans-serif; text-align:center; margin-top:100px;'>
            <div style='font-size:80px; margin-bottom:20px;'>🛡️</div>
            <h1 style='color:#ef4444; font-weight:900; letter-spacing:-1px;'>GÜVENLİK İHLALİ (CSRF)</h1>
            <p style='color:#6b7280; font-size:18px; max-width:500px; margin:0 auto 30px auto;'>
                Geçersiz form isteği algılandı. Formu yetkisiz bir kaynaktan göndermeye çalışmış olabilirsiniz veya oturum süreniz dolmuş olabilir.
            </p>
            <a href='index.php' style='display:inline-block; background:#111827; color:#fff; padding:15px 30px; text-decoration:none; border-radius:20px; font-weight:bold; letter-spacing:1px; text-transform:uppercase;'>Ana Sayfaya Dön</a>
        </div>");
    }
}

// ID tanımlamalarını en başta yapalım
$u_id = $_SESSION['user_id'] ?? null;
$e_id = $_SESSION['esnaf_id'] ?? null;
$rol = $_SESSION['rol'] ?? 0; 
$user_id = $u_id ?: $e_id;

// --- 1. BÖLÜM: ADRES İŞLEMLERİ ---
if (isset($_POST['asil_adres_guncelle'])) {
    if (!$u_id) { header("Location: giris.php"); exit; }
    
    $il = htmlspecialchars($_POST['il']);
    $ilce = htmlspecialchars($_POST['ilce']);
    $mahalle = htmlspecialchars($_POST['mahalle']);
    $sokak = htmlspecialchars($_POST['sokak']);
    $bina_no = htmlspecialchars($_POST['bina_no']);

    $guncelle = $db->prepare("UPDATE kullanici_giris SET 
        asıl_il = ?, asıl_ilce = ?, asıl_mahalle = ?, asıl_sokak = ?, asıl_bina_no = ? 
        WHERE user_id = ?");
    $sonuc = $guncelle->execute([$il, $ilce, $mahalle, $sokak, $bina_no, $u_id]);

    header("Location: hesabim.php?durum=" . ($sonuc ? "ok" : "no"));
    exit;
}

if (isset($_POST['ek_adres_kaydet'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }
    
    $baslik = htmlspecialchars($_POST['adres_basligi']);
    $il = htmlspecialchars($_POST['il']);
    $ilce = htmlspecialchars($_POST['ilce']);
    $mahalle = htmlspecialchars($_POST['mahalle']);
    $sokak = htmlspecialchars($_POST['sokak']);
    $bina_no = htmlspecialchars($_POST['bina_no']);

    if ($u_id) {
        $ekle = $db->prepare("INSERT INTO kullanici_adresler SET user_id=?, adres_basligi=?, il=?, ilce=?, mahalle=?, sokak=?, bina_no=?");
        $sonuc = $ekle->execute([$u_id, $baslik, $il, $ilce, $mahalle, $sokak, $bina_no]);
    } else {
        $ekle = $db->prepare("INSERT INTO kullanici_adresler SET esnaf_id=?, adres_basligi=?, il=?, ilce=?, mahalle=?, sokak=?, bina_no=?");
        $sonuc = $ekle->execute([$e_id, $baslik, $il, $ilce, $mahalle, $sokak, $bina_no]);
    }
    header("Location: hesabim.php?durum=" . ($sonuc ? "ok" : "no"));
    exit;
}

// GÜVENLİK GÜNCELLEMESİ: URL'DEN GET İLE SİLME YERİNE GÜVENLİ POST KORUMASI YAPILDI
if (isset($_POST['adres_sil'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }
    
    $adres_id = $_POST['adres_sil'];
    if ($u_id) {
        $sil = $db->prepare("DELETE FROM kullanici_adresler WHERE adres_id=? AND user_id=?");
        $sonuc = $sil->execute([$adres_id, $u_id]);
    } else {
        $sil = $db->prepare("DELETE FROM kullanici_adresler WHERE adres_id=? AND esnaf_id=?");
        $sonuc = $sil->execute([$adres_id, $e_id]);
    }
    header("Location: hesabim.php?durum=" . ($sonuc ? "silindi" : "hata"));
    exit;
}

// --- GÜVENLİK GÜNCELLEME VE DOĞRULAMA ---
if (isset($_POST['dogrulama_iste'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }

    $islem_turu = $_POST['islem_turu']; 
    $yeni_veri = htmlspecialchars($_POST['yeni_veri']);
    
    if ($u_id) {
        $sorgu = $db->prepare("SELECT email, ad_soyad FROM kullanici_giris WHERE user_id = ?");
        $sorgu->execute([$u_id]);
        $tablo = "kullanici_giris";
        $id_sutun = "user_id";
    } else {
        $sorgu = $db->prepare("SELECT eg.email, e.dukkan_adi as ad_soyad FROM esnaf_giris eg JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id WHERE eg.esnaf_id = ?");
        $sorgu->execute([$e_id]);
        $tablo = "esnaf_giris";
        $id_sutun = "esnaf_id";
    }
    
    $bilgi = $sorgu->fetch(PDO::FETCH_ASSOC);
    $mevcut_email = $bilgi['email'];
    $isim = $bilgi['ad_soyad'];

    $kod = rand(100000, 999999);
    $son_tarih = date("Y-m-d H:i:s", strtotime('+10 minutes'));

    $kod_guncelle = $db->prepare("UPDATE $tablo SET dogrulama_kod = ?, kod_son_tarih = ?, kod_durum = 0 WHERE $id_sutun = ?");
    $kod_sonuc = $kod_guncelle->execute([$kod, $son_tarih, $user_id]);

    if ($kod_sonuc) {
        $mail_durum = mailGonder($mevcut_email, $isim, $kod);
        if ($mail_durum) {
            $_SESSION['gecici_islem'] = ['tur' => $islem_turu, 'veri' => $yeni_veri];
            header("Location: dogrulama.php?islem=" . $islem_turu);
        } else {
            header("Location: hesabim.php?durum=mailhata");
        }
    } else {
        header("Location: hesabim.php?durum=hata");
    }
    exit;
}

// GÜVENLİK GÜNCELLEMESİ: URL HIJACKING ENGELLENDİ, KONUM DEĞİŞİMİ GÜVENLİ POST YAPILDI
if (isset($_POST['mahalle_sec'])) {
    $secilen = htmlspecialchars($_POST['mahalle_sec']);
    $kaydedilecek = ($secilen == 'tum') ? null : $secilen;

    if ($u_id) {
        $db->prepare("UPDATE kullanici_giris SET son_secilen_mahalle = ? WHERE user_id = ?")->execute([$kaydedilecek, $u_id]);
    } elseif ($e_id) {
        $db->prepare("UPDATE esnaf_giris SET son_secilen_mahalle = ? WHERE esnaf_id = ?")->execute([$kaydedilecek, $e_id]);
    }
    
    $_SESSION['son_secilen_mahalle'] = $kaydedilecek;
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit;
}

// --- 3. BÖLÜM: SEPET SİSTEMİ (GÜNCELLENMİŞ VE TAM UYUMLU KISIM) ---
if (isset($_POST['sepet_ekle'])) {
    $urun_id = $_POST['sepet_ekle'];
    $sepet_tipi = $_POST['tip'] ?? 'normal'; 
    
    $urun_sor = $db->prepare("SELECT u.*, e.dukkan_adi FROM urunler u JOIN esnaflar e ON u.dukkan_id = e.dukkan_id WHERE u.urun_id = ?");
    $urun_sor->execute([$urun_id]);
    $urun = $urun_sor->fetch(PDO::FETCH_ASSOC);

    if ($urun) {
        $sepet_key = $urun_id . "_" . $sepet_tipi;
        if (!isset($_SESSION['sepet'][$sepet_key])) {
            $_SESSION['sepet'][$sepet_key] = [
                'urun_id' => $urun_id,
                'ad' => $urun['urun_adi'],
                'fiyat' => $urun['fiyat'],
                'foto' => $urun['urun_foto'],
                'dukkan_adi' => $urun['dukkan_adi'],
                'dukkan_id' => $urun['dukkan_id'],
                'tip' => $sepet_tipi,
                'adet' => 1
            ];
        } else {
            $_SESSION['sepet'][$sepet_key]['adet']++;
        }

        if ($user_id) {
            $sutun = $u_id ? "user_id" : "esnaf_id";
            $kontrol = $db->prepare("SELECT * FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?");
            $kontrol->execute([$user_id, $urun_id, $sepet_tipi]);

            if ($kontrol->rowCount() > 0) {
                $db->prepare("UPDATE sepet SET adet = adet + 1 WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun_id, $sepet_tipi]);
            } else {
                $db->prepare("INSERT INTO sepet SET $sutun = ?, urun_id = ?, adet = 1, sepet_tipi = ?")->execute([$user_id, $urun_id, $sepet_tipi]);
            }
        }
    }
    
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        $ref = $_SERVER['HTTP_REFERER'] ?? 'sepetim.php';
        if (strpos($ref, 'sepetim.php') !== false) {
            header("Location: sepetim.php?tab=" . $sepet_tipi);
        } else {
            header("Location: " . $ref);
        }
    }
    exit;
}

if (isset($_POST['sepet_sil'])) {
    $id = $_POST['sepet_sil']; 
    unset($_SESSION['sepet'][$id]);
    $parca = explode('_', $id);
    $tab = $parca[1] ?? 'normal'; 

    if ($user_id) {
        $sutun = $u_id ? "user_id" : "esnaf_id";
        $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $parca[0], $tab]);
    }
    header("Location: sepetim.php?tab=" . $tab); 
    exit;
}

if (isset($_POST['sepet_artir'])) {
    $id = $_POST['sepet_artir']; 
    $parca = explode('_', $id);
    $tab = $parca[1] ?? 'normal'; 

    if (isset($_SESSION['sepet'][$id])) {
        $_SESSION['sepet'][$id]['adet']++;
        if ($user_id) {
            $sutun = $u_id ? "user_id" : "esnaf_id";
            $db->prepare("UPDATE sepet SET adet = adet + 1 WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $parca[0], $tab]);
        }
    }
    header("Location: sepetim.php?tab=" . $tab); 
    exit;
}

if (isset($_POST['sepet_azalt'])) {
    $id = $_POST['sepet_azalt'];
    $parca = explode('_', $id);
    $tab = $parca[1] ?? 'normal'; 

    if (isset($_SESSION['sepet'][$id])) {
        $sutun = $u_id ? "user_id" : "esnaf_id";
        if ($_SESSION['sepet'][$id]['adet'] > 1) {
            $_SESSION['sepet'][$id]['adet']--;
            if ($user_id) {
                $db->prepare("UPDATE sepet SET adet = adet - 1 WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $parca[0], $tab]);
            }
        } else {
            unset($_SESSION['sepet'][$id]);
            if ($user_id) {
                $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $parca[0], $tab]);
            }
        }
    }
    header("Location: sepetim.php?tab=" . $tab); 
    exit;
}

// --- 4. BÖLÜM: SİPARİŞİ TAMAMLA ---
if (isset($_POST['siparis_ver'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }
    
    $teslimat_adresi = htmlspecialchars($_POST['secili_adres_metni'] ?? 'Adres Seçilmedi');
    $siparis_notu = htmlspecialchars($_POST['siparis_notu'] ?? '');
    $odeme_yontemi = htmlspecialchars($_POST['odeme_yontemi'] ?? 'kapida'); 
    $secili_urun_keys = $_POST['secili_urunler'] ?? []; 

    if (empty($secili_urun_keys)) { header("Location: sepetim.php?durum=urusecilmedi"); exit; }

    if ($odeme_yontemi == 'online_kart') {
        $gecici_siparis_no = rand(100000, 999999);
        
        $_SESSION['siparis_hazirlik'] = [
            'siparis_no' => $gecici_siparis_no,
            'teslimat_adresi' => $teslimat_adresi,
            'siparis_notu' => $siparis_notu,
            'odeme_yontemi' => $odeme_yontemi,
            'secili_urun_keys' => $secili_urun_keys,
            'teslim_tarihleri' => $_POST['teslim_tarihi'] ?? [],
            'teslim_saatleri' => $_POST['teslim_saati'] ?? []
        ];

        header("Location: odeme.php?siparis_no=$gecici_siparis_no");
        exit;
    }

    $ortak_siparis_no = "K-" . rand(100000, 999999);
    $hata_var = false;

    try {
        $db->beginTransaction();

        foreach ($secili_urun_keys as $key) {
            if (isset($_SESSION['sepet'][$key])) {
                $urun = $_SESSION['sepet'][$key];
                $toplam_fiyat = $urun['fiyat'] * $urun['adet'];
                $t_tarih = ($urun['tip'] == 'ayir') ? ($_POST['teslim_tarihi'][$key] ?? null) : null;
                $t_saat  = ($urun['tip'] == 'ayir') ? ($_POST['teslim_saati'][$key] ?? null) : null;

                $siparis_ekle = $db->prepare("INSERT INTO siparisler SET 
                    siparis_no = ?, user_id = ?, dukkan_id = ?, urun_id = ?, urun_adi = ?, 
                    adet = ?, fiyat = ?, toplam_fiyat = ?, teslimat_adresi = ?, 
                    sepet_tipi = ?, teslim_tarihi = ?, teslim_saati = ?, siparis_notu = ?, 
                    durum = 'Beklemede', odeme_yontemi = ?, odeme_durumu = 'Beklemede'");
                
                $sonuc = $siparis_ekle->execute([
                    $ortak_siparis_no, $user_id, $urun['dukkan_id'], $urun['urun_id'], $urun['ad'] ?? $urun['urun_adi'], 
                    $urun['adet'], $urun['fiyat'], $toplam_fiyat, $teslimat_adresi, 
                    $urun['tip'], $t_tarih, $t_saat, trim($siparis_notu), $odeme_yontemi
                ]);

                if ($sonuc) {
                    unset($_SESSION['sepet'][$key]);
                    $sutun = $u_id ? "user_id" : "esnaf_id";
                    $p = explode('_', $key);
                    $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $p[0], $p[1] ?? 'normal']);
                } else { $hata_var = true; }
            }
        }

        if (!$hata_var) {
            $db->commit();
            $_SESSION['son_siparis_no'] = $ortak_siparis_no;
            $_SESSION['son_siparis_adres'] = $teslimat_adresi;
            header("Location: sonuckapi.php?islem=tamam&no=" . $ortak_siparis_no);
            exit;
        } else { 
            $db->rollBack();
            header("Location: sepetim.php?durum=hata"); 
            exit;
        }

    } catch (Exception $e) {
        $db->rollBack();
        header("Location: sepetim.php?durum=hata"); 
        exit;
    }
}

// --- 5. BÖLÜM: ESNAF VE ÜRÜN İŞLEMLERİ (GÜVENLİ UPLOAD VE POST KORUMALARI) ---
if (isset($_POST['urun_kaydet'])) {
    if (!$e_id) { exit("Yetkisiz!"); }
    $yeni_urun_id = 0; $durum = false;
    while ($durum == false) {
        $rastgele_sayi = rand(1111111, 9999999);
        $kontrol = $db->prepare("SELECT urun_id FROM urunler WHERE urun_id = ?");
        $kontrol->execute([$rastgele_sayi]);
        if ($kontrol->rowCount() == 0) { $yeni_urun_id = $rastgele_sayi; $durum = true; }
    }
    $dukkan_id = $_POST['dukkan_id'];
    $urun_adi = htmlspecialchars($_POST['urun_adi']);
    $fiyat = number_format((float)$_POST['fiyat'], 2, '.', '');
    $stok = $_POST['stok_miktari'];
    $urun_aciklama = htmlspecialchars($_POST['urun_aciklama'] ?? ''); 
    $tazelik = htmlspecialchars($_POST['tazelik_gunu']);
    $ayirt_edilebilir = isset($_POST['ayirt_edilebilir']) ? 1 : 0; 
    
    $urun_foto = "";
    if (isset($_FILES['urun_foto']) && $_FILES['urun_foto']['error'] == 0 && $_FILES['urun_foto']['size'] > 0) {
        $izin_verilen = ['jpg', 'jpeg', 'png', 'webp'];
        $izin_tipler = ['image/jpeg', 'image/png', 'image/webp'];
        $uzanti = strtolower(pathinfo($_FILES['urun_foto']['name'], PATHINFO_EXTENSION));
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tip = finfo_file($finfo, $_FILES['urun_foto']['tmp_name']);
        finfo_close($finfo);

        if (in_array($uzanti, $izin_verilen) && in_array($tip, $izin_tipler)) {
            $yeni_ad = "urun_" . md5(uniqid(rand(), true)) . "." . $uzanti;
            if (move_uploaded_file($_FILES['urun_foto']['tmp_name'], 'img/urunler/' . $yeni_ad)) { 
                $urun_foto = $yeni_ad; 
            }
        } else {
            die("HATA: Sadece JPG, PNG veya WEBP formatında resim yükleyebilirsiniz!");
        }
    }
    
    $ekle = $db->prepare("INSERT INTO urunler SET urun_id=?, dukkan_id=?, urun_adi=?, fiyat=?, stok_miktari=?, tazelik_gunu=?, urun_aciklama=?, ayirt_edilebilir=?, urun_foto=?");
    $sonuc = $ekle->execute([$yeni_urun_id, $dukkan_id, $urun_adi, $fiyat, $stok, $tazelik, $urun_aciklama, $ayirt_edilebilir, $urun_foto]);
    
    header("Location: hesabim.php?durum=" . ($sonuc ? "uruneklendi" : "hata"));
    exit;
}

if (isset($_POST['esnaf_vitrin_guncelle'])) {
    if (!$e_id) { exit; }
    $d_adi = htmlspecialchars($_POST['dukkan_adi']);
    $e_tipi = htmlspecialchars($_POST['esnaf_tipi']);
    $d_aciklama = htmlspecialchars($_POST['dukkan_aciklama']);
    $ilce = htmlspecialchars($_POST['ilce']);
    $mahalle = htmlspecialchars($_POST['mahalle']);

    $esnaf_sor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
    $esnaf_sor->execute([$e_id]);
    $d_id = $esnaf_sor->fetch(PDO::FETCH_ASSOC)['dukkan_id'];

    $parametreler = [$d_adi, $e_tipi, $d_aciklama, $ilce, $mahalle];
    $logo_sql = "";
    
    if (isset($_FILES['dukkan_logo']) && $_FILES['dukkan_logo']['error'] == 0 && $_FILES['dukkan_logo']['size'] > 0) {
        $izin_verilen = ['jpg', 'jpeg', 'png', 'webp'];
        $izin_tipler = ['image/jpeg', 'image/png', 'image/webp'];
        $uzanti = strtolower(pathinfo($_FILES['dukkan_logo']['name'], PATHINFO_EXTENSION));
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tip = finfo_file($finfo, $_FILES['dukkan_logo']['tmp_name']);
        finfo_close($finfo);

        if (in_array($uzanti, $izin_verilen) && in_array($tip, $izin_tipler)) {
            $yeni_ad = "logo_" . md5(uniqid(rand(), true)) . "." . $uzanti;
            if (move_uploaded_file($_FILES['dukkan_logo']['tmp_name'], 'img/dukkanlar/' . $yeni_ad)) {
                $logo_sql = ", dukkan_logo = ?"; 
                $parametreler[] = $yeni_ad; 
            }
        } else {
            die("HATA: Sadece JPG, PNG veya WEBP formatında resim yükleyebilirsiniz!");
        }
    }
    
    $parametreler[] = $d_id;
    $guncelle = $db->prepare("UPDATE esnaflar SET dukkan_adi=?, esnaf_tipi=?, dukkan_aciklama=?, ilce=?, mahalle=? $logo_sql WHERE dukkan_id=?");
    $sonuc = $guncelle->execute($parametreler);
    header("Location: hesabim.php?durum=" . ($sonuc ? "ok" : "hata"));
    exit;
}

if (isset($_POST['urun_duzenle_guncelle'])) {
    if (!$e_id) { exit("Yetkisiz!"); }
    
    $urun_id = htmlspecialchars($_POST['urun_id']);
    $urun_adi = htmlspecialchars($_POST['urun_adi']);
    $fiyat = number_format((float)$_POST['fiyat'], 2, '.', '');
    $stok = htmlspecialchars($_POST['stok_miktari']);
    $urun_aciklama = htmlspecialchars($_POST['urun_aciklama'] ?? '');
    $tazelik = htmlspecialchars($_POST['tazelik_gunu'] ?? '');

    $esnaf_sor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
    $esnaf_sor->execute([$e_id]);
    $d_id = $esnaf_sor->fetch(PDO::FETCH_ASSOC)['dukkan_id'];

    $parametreler = [$urun_adi, $fiyat, $stok, $tazelik, $urun_aciklama];
    $foto_sql = "";
    
    if (isset($_FILES['urun_foto']) && $_FILES['urun_foto']['error'] == 0 && $_FILES['urun_foto']['size'] > 0) {
        $izin_verilen = ['jpg', 'jpeg', 'png', 'webp'];
        $izin_tipler = ['image/jpeg', 'image/png', 'image/webp'];
        $uzanti = strtolower(pathinfo($_FILES['urun_foto']['name'], PATHINFO_EXTENSION));
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tip = finfo_file($finfo, $_FILES['urun_foto']['tmp_name']);
        finfo_close($finfo);

        if (in_array($uzanti, $izin_verilen) && in_array($tip, $izin_tipler)) {
            $yeni_ad = "urun_" . md5(uniqid(rand(), true)) . "." . $uzanti;
            if (move_uploaded_file($_FILES['urun_foto']['tmp_name'], 'img/urunler/' . $yeni_ad)) {
                $foto_sql = ", urun_foto = ?";
                $parametreler[] = $yeni_ad;
            }
        } else {
            die("HATA: Sadece JPG, PNG veya WEBP formatında resim yükleyebilirsiniz!");
        }
    }
    
    $parametreler[] = $urun_id;
    $parametreler[] = $d_id;

    $guncelle = $db->prepare("UPDATE urunler SET urun_adi=?, fiyat=?, stok_miktari=?, tazelik_gunu=?, urun_aciklama=? $foto_sql WHERE urun_id=? AND dukkan_id=?");
    $sonuc = $guncelle->execute($parametreler);

    header("Location: hesabim.php?durum=" . ($sonuc ? "urunguncellendi" : "hata"));
    exit;
}

// GÜVENLİK GÜNCELLEMESİ: GET METODU YERİNE ÜRÜN SİLME İŞLEMİ GÜVENLİ POST VE CSRF KALKANI ARKASINA ALINDI
if (isset($_POST['urun_sil'])) {
    if (!$e_id) { exit("Yetkisiz!"); }
    $urun_id = htmlspecialchars($_POST['urun_sil']);

    $esnaf_sor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
    $esnaf_sor->execute([$e_id]);
    $d_id = $esnaf_sor->fetch(PDO::FETCH_ASSOC)['dukkan_id'];

    $sil = $db->prepare("DELETE FROM urunler WHERE urun_id=? AND dukkan_id=?");
    $sonuc = $sil->execute([$urun_id, $d_id]);

    header("Location: hesabim.php?durum=" . ($sonuc ? "urunsilindi" : "hata"));
    exit;
}

ob_end_flush();
?>