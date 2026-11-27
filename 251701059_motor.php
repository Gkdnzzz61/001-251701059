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
        $ek = 0;
        if ($s['yogunluk']) {
            $adet = 2;
            $ek = 10;
            $s['yogunluk'] = false;
        }
        $tutar = $u['fiyat'] * $adet + $ek;
        $metin = $m['ad'] . ' (' . $m['tip'] . ', bütçe ' . $m['butce'] . ' TL) ' . $u['ad'] . ' istiyor → ';
        if ($u['stok'] >= $adet && $m['butce'] >= $u['fiyat'] * $adet) {
            $s['kasa'] += $tutar;
            $s['urunler'][$k]['stok'] -= $adet;
            $s['seri']++;
            if ($s['urunler'][$k]['stok'] <= 3 && !$s['zam'][$k]) {
                $s['urunler'][$k]['fiyat'] += 5;
                $s['zam'][$k] = true;
            }
            $s['log'][] = $metin . 'Satış: ' . $adet . ' adet';
        } else {
            $s['seri'] = 0;
            $s['ret_sayac'][$k]++;
            $s['gunluk_ret']++;
            $s['log'][] = $metin . 'Ret';
        }
        $o = olay($s['no'], $sira);
        if ($o === 'bahsis') {
            $s['kasa'] += 20;
            $s['log'][] = 'Memnun müşteri';
        } elseif ($o === 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = 'Öğle yoğunluğu';
        } elseif ($o === 'elektrik') {
            $s['elektrik']++;
            $s['log'][] = 'Elektrik kesintisi';
        } elseif ($o === 'tedarik') {
            $s['log'][] = 'Tedarik';
        }
    } elseif ($a === 'G') {
        $s['kasa'] -= 50 + 10 * $s['gun'];
        foreach (['tost', 'hamburger'] as $k) {
            $s['urunler'][$k]['stok'] -= intdiv($s['urunler'][$k]['stok'], 2);
        }
        $s['log'][] = 'Gün ' . $s['gun'] . ' kapandı';
        $s['gun']++;
        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        if ($s['gun'] > 5) {
            $s['gun'] = 5;
            $s['bitti'] = true;
        }
    } elseif (str_starts_with($a, 'T-')) {
        $p = explode('-', $a);
        $k = $p[1];
        $adet = (int)$p[2];
        $s['urunler'][$k]['stok'] += $adet;
    }
    return $s;
}
 
