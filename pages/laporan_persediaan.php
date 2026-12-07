<?php
$rows = q("
    SELECT kode_barang, nama_barang, stok, stok_minimum, harga_beli
    FROM barang
    ORDER BY kode_barang
");

$totalStok  = 0;
$totalNilai = 0;
foreach ($rows as $r) {
    $totalStok  += $r['stok'];
    $totalNilai += $r['stok'] * $r['harga_beli'];
}
?>

<div class=stats>
  <div class=card>Total jenis barang<b><?=count($rows)?></b></div>
  <div class=card>Total stok<b><?=$totalStok?></b></div>
  <div class=card>Nilai persediaan<b>Rp <?=rp($totalNilai)?></b></div>
</div>

<div class=card>
  <table>
    <tr>
      <th>Kode</th><th>Nama barang</th>
      <th class=n>Stok</th><th class=n>Harga beli</th>
      <th class=n>Nilai</th><th>Status</th>
    </tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?=h($r['kode_barang'])?></td>
      <td><?=h($r['nama_barang'])?></td>
      <td class=n><?=h($r['stok'])?></td>
      <td class=n><?=rp($r['harga_beli'])?></td>
      <td class=n><?=rp($r['stok'] * $r['harga_beli'])?></td>
      <td><?=($r['stok'] <= ($r['stok_minimum'] ?? 0)) ? 'Stok menipis' : 'Aman'?></td>
    </tr>
    <?php endforeach ?>
    <?php if (!$rows): ?>
    <tr><td colspan=6>Belum ada barang.</td></tr>
    <?php endif ?>
    <tr>
      <th colspan=2>Total</th>
      <th class=n><?=$totalStok?></th>
      <th></th>
      <th class=n><?=rp($totalNilai)?></th>
      <th></th>
    </tr>
  </table>
</div>