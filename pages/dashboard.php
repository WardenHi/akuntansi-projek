<?php
/* ---------- Totals per account type (all time) ---------- */
$aset = $kewajiban = $modal = $pendapatan = $beban = 0;

foreach (tb('1900-01-01', '2999-12-31') as $row) {
    $net = $row['d'] - $row['k'];   // debit minus kredit

    switch ($row['tipe']) {
        case 'Aset':       $aset       += $net; break;
        case 'Kewajiban':  $kewajiban  -= $net; break;
        case 'Modal':      $modal      -= $net; break;
        case 'Pendapatan': $pendapatan -= $net; break;
        case 'Beban':      $beban      += $net; break;
    }
}

/* ---------- Remaining debts and receivables ---------- */
$hp = [];
foreach (q("SELECT jenis, SUM(debit) d, SUM(kredit) k FROM hutang_piutang GROUP BY jenis") as $row) {
    $hp[$row['jenis']] = $row;
}
$hutang   = ($hp['hutang']['k']   ?? 0) - ($hp['hutang']['d']   ?? 0);
$piutang  = ($hp['piutang']['d']  ?? 0) - ($hp['piutang']['k']  ?? 0);

/* ---------- Items at or below minimum stock ---------- */
$lowStock = q("
    SELECT COUNT(*) c
    FROM barang b
    WHERE COALESCE((SELECT SUM(jumlah_stok) FROM stok s WHERE s.id_barang = b.id_barang), 0)
          <= COALESCE(b.stok_minimum, 0)
")[0]['c'];

/* ---------- Summary cards ---------- */
$laba  = $pendapatan - $beban;
$cards = [
    'Total aset'            => $aset,
    'Kewajiban'             => $kewajiban,
    'Modal + laba berjalan' => $modal + $laba,
    'Laba (rugi) bersih'    => $laba,
    'Sisa hutang'           => $hutang,
    'Sisa piutang'          => $piutang,
];

/* ---------- Accounting cycle shortcuts ---------- */
$steps = [
    '?p=jurnal'                  => '1. Jurnal umum',
    '?p=bukubesar'               => '2. Buku besar',
    '?p=neraca_awal'             => '3. Neraca saldo awal',
    '?p=jurnal&add=penyesuaian'  => '4. Jurnal penyesuaian',
    '?p=neraca_akhir'            => '5. Neraca saldo akhir',
    '?p=posisi'                  => '6. Posisi keuangan',
    '?p=labarugi'                => '7. Laba rugi',
];
?>

<div class=stats>
  <?php foreach ($cards as $label => $value): ?>
    <div class=card><?=$label?><b>Rp <?=rp($value)?></b></div>
  <?php endforeach ?>
</div>

<?php if ($lowStock): ?>
  <div class=msg>
    <?=$lowStock?> barang berada di bawah atau sama dengan stok minimum.
    <a href="?p=barang">Lihat barang</a>
  </div>
<?php endif ?>

<div class=card>
  <b>Siklus akuntansi</b>
  <p class=steps>
    <?php /* kept on one line so there is no whitespace between the buttons */ ?>
    <?php foreach ($steps as $href => $label): ?><a class=btn href="<?=$href?>"><?=$label?></a><?php endforeach ?>
  </p>
</div>