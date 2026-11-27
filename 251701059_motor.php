<?php
declare(strict_types=1);
function adim(array $s, string $a): array {
    if ($s['bitti']) {
        return $s;
    }
    $x = $s['no'] % 10;
    $y = intdiv($s['no'], 10) % 10;
    if ($a === 'M') {
        if ($s['gunluk_musteri'] >= 5) {
            return $s;
        }
        $s['musteri_sira']++;
        $s['gunluk_musteri']++;
        $sira = $s['musteri_sira'];
        $m = musteri($s['no'], $sira);
        $k = $m['urun'];
        $u = $s['urunler'][$k];
        $adet = 1;
        if ($s['yogunluk']) {
            $adet = 2;
            $s['yogunluk'] = false;
        }
        $fiyat = $u['fiyat'];
        if ($m['tip'] === 'Burslu Öğrenci' || $m['tip'] === 'Öğrenci') {
            $fiyat = $u['fiyat'] - intdiv($u['fiyat'] * 15, 100);
        }
        $metin = $m['ad'] . ' (' . $m['tip'] . ', bütçe ' . $m['butce'] . ' TL) ' . $u['ad'] . ' istiyor → ';
        $ceza = 0;
        if ($s['elektrik'] > 0) {
            $s['elektrik']--;
            $ceza = 8;
        } elseif ($u['stok'] < $adet) {
            $ceza = 6;
        } elseif ($m['butce'] < $fiyat * $adet) {
            $ceza = 8;
        }
        $satis = $ceza === 0;
        if ($satis) {
            $s['kasa'] += $fiyat * $adet;
            $s['urunler'][$k]['stok'] -= $adet;
            $s['memnuniyet'] = min(100, $s['memnuniyet'] + 2);
            $s['seri']++;
            if ($s['seri'] === 3) {
                $s['kasa'] += 10;
            }
            if ($s['urunler'][$k]['stok'] <= 3 && !$s['zam'][$k]) {
                $s['urunler'][$k]['fiyat'] += 5;
                $s['zam'][$k] = true;
            }
            $s['log'][] = $metin . 'Satış: ' . $adet . ' adet';
        } else {
            $s['memnuniyet'] -= $ceza;
            $s['seri'] = 0;
            $s['ret_sayac'][$k]++;
            $s['gunluk_ret']++;
            $s['log'][] = $metin . 'Satış yok';
        }
        $o = olay($s['no'], $sira);
        if ($o === 'bahsis') {
            $s['kasa'] += 20;
            $s['log'][] = 'Memnun müşteri';
        } elseif ($o === 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = 'Öğle yoğunluğu';
        } elseif ($o === 'elektrik') {
            $s['elektrik'] = 2;
            $s['log'][] = 'Elektrik kesintisi';
        } elseif ($o === 'tedarik') {
            $en = 'tost';
            foreach ($s['urunler'] as $uk => $uv) {
                if ($uv['stok'] > $s['urunler'][$en]['stok']) {
                    $en = $uk;
                }
            }
            $s['urunler'][$en]['stok'] = max(0, $s['urunler'][$en]['stok'] - 2);
            $s['log'][] = 'Tedarik sorunu';
        }
    } elseif ($a === 'G') {
        if ($s['gunluk_musteri'] < 5) {
            return $s;
        }
        $s['kasa'] -= 50 + 10 * $s['gun'];
        foreach (['tost', 'hamburger'] as $k) {
            $s['urunler'][$k]['stok'] -= intdiv($s['urunler'][$k]['stok'], 2);
        }
        if ($s['gunluk_ret'] >= 2) {
            $s['memnuniyet'] -= 5;
        } elseif ($s['gunluk_ret'] === 0) {
            $s['memnuniyet'] = min(100, $s['memnuniyet'] + 3);
        }
        $s['log'][] = 'Gün ' . $s['gun'] . ' kapandı';
        $s['gun']++;
        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        $s['elektrik'] = 0;
        $s['yogunluk'] = false;
        $s['seri'] = 0;
        if ($s['gun'] > 5) {
            $s['gun'] = 5;
            $s['bitti'] = true;
            $s['kazandi'] = $s['kasa'] > 1000 && $s['memnuniyet'] >= 50;
        }
    } elseif (str_starts_with($a, 'T-')) {
        $p = explode('-', $a);
        $k = $p[1];
        $adet = min(10, (int)$p[2]);
        $maliyet = $s['urunler'][$k]['fiyat'] * 2 * $adet;
        if ($adet >= 5) {
            $maliyet = intdiv($maliyet * 80, 100);
        }
        $s['kasa'] -= $maliyet;
        $s['urunler'][$k]['stok'] += $adet;
        $s['log'][] = $s['urunler'][$k]['ad'] . ' tedarik: ' . $adet . ' adet';
    }
    return $s;
}
