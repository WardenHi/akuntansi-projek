<?php
[$dari, $sampai] = rng();  // date filter, sets $dari and $sampai

/* ---------- Group balances (cumulative up to the end date) ---------- */
$groups       = [];   // kelompok => [[nama_akun, saldo], ...]
$labaBerjalan = 0;    // current-period profit = pendapatan - beban

foreach (tb('1900-01-01', $sampai) as $row) {
    $saldo = sal($row);

    // Assets with a kredit normal balance (e.g. accumulated depreciation) reduce total assets
    if ($row['tipe'] == 'Aset' && $row['saldo_normal'] == 'kredit') {
        $saldo = -$saldo;
    }

    if ($row['tipe'] == 'Pendapatan') {
        $labaBerjalan += $saldo;
    } elseif ($row['tipe'] == 'Beban') {
        $labaBerjalan -= $saldo;
    } else {
        $groups[$row['kelompok']][] = [$row['nama_akun'], $saldo];
    }
}

// Current profit is shown as part of equity
$groups['Modal'][] = ['Laba Berjalan', $labaBerjalan];

/* ---------- Which groups appear under which side: kelompok => card title ---------- */
$assetSections = [
    'Aktiva Lancar' => 'Aktiva Lancar (Current Asset)',
    'Aktiva Tetap'  => 'Aktiva Tetap (Fixed Asset)',
];
$liabilityEquitySections = [
    'Kewajiban Lancar'  => 'Kewajiban (Liability)',
    'Kewajiban Lainnya' => 'Kewajiban Lainnya (Other Liability)',
    'Modal'             => 'Modal (Equity)',
];
?>

<p>
  Periode: <?=h($dari)?> s/d <?=h($sampai)?>
  <small>(saldo kumulatif sampai tanggal akhir)</small>
</p>

<?php
// blok() prints a card and returns its total
$totalAset = 0;
foreach ($assetSections as $kelompok => $title) {
    $totalAset += blok($title, $groups[$kelompok] ?? []);
}

$totalKewajibanModal = 0;
foreach ($liabilityEquitySections as $kelompok => $title) {
    $totalKewajibanModal += blok($title, $groups[$kelompok] ?? []);
}
?>

<div class=card>
  <b>Total aset: <?=rp($totalAset)?> &nbsp; | &nbsp; Total kewajiban + modal: <?=rp($totalKewajibanModal)?></b>
</div>