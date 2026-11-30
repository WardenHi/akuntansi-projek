<?php
[$dari, $sampai] = rng();   // date filter, sets $dari and $sampai

/* ---------- Collect income and expense accounts for the period ---------- */
$pendapatan = [];
$beban      = [];

foreach (tb($dari, $sampai) as $row) {
    $saldo = sal($row);

    if ($row['tipe'] == 'Pendapatan') {
        $pendapatan[] = [$row['nama_akun'], $saldo];
    }
    if ($row['tipe'] == 'Beban') {
        $beban[] = [$row['nama_akun'], $saldo];
    }
}

// blok() prints a card and returns its total
$totalPendapatan = blok('Pendapatan', $pendapatan);
$totalBeban      = blok('Pengeluaran (Beban)', $beban);
?>

<div class=card>
  <b>Laba (rugi) bersih: Rp <?=rp($totalPendapatan - $totalBeban)?></b>
</div>