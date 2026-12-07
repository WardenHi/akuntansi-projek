<?php
// Shared by "neraca_awal" and "neraca_akhir" ($mode comes from index.php)
[$dari, $sampai] = rng();  // date filter, sets $dari and $sampai

$afterAdjustments = ($_GET['p'] == 'neraca_akhir');
$subtitle = $afterAdjustments ? 'Setelah penyesuaian' : 'Sebelum penyesuaian';

/* ---------- Trial balance rows: net balance goes to debit or kredit ---------- */
$lines       = [];
$totalDebit  = 0;
$totalKredit = 0;

foreach (tb($dari, $sampai, $afterAdjustments) as $row) {
    $net = $row['d'] - $row['k'];
    if (abs($net) < 0.001) continue;   // skip accounts with no balance

    $debit  = $net > 0 ? $net : 0;
    $kredit = $net < 0 ? -$net : 0;

    $totalDebit  += $debit;
    $totalKredit += $kredit;
    $lines[] = ['akun' => $row, 'debit' => $debit, 'kredit' => $kredit];
}

$isBalanced = abs($totalDebit - $totalKredit) < 0.01;
?>

<p><?=$subtitle?></p>

<div class=card>
  <table>
    <tr>
      <th>Kode</th><th>Nama Akun</th>
      <th class=n>Debit</th><th class=n>Kredit</th>
    </tr>

    <?php foreach ($lines as $line): ?>
    <tr>
      <td><?=h($line['akun']['kode_akun'])?></td>
      <td><?=h($line['akun']['nama_akun'])?></td>
      <td class=n><?=$line['debit']  ? rp($line['debit'])  : ''?></td>
      <td class=n><?=$line['kredit'] ? rp($line['kredit']) : ''?></td>
    </tr>
    <?php endforeach ?>

    <tr>
      <th colspan=2>Total</th>
      <th class=n><?=rp($totalDebit)?></th>
      <th class=n><?=rp($totalKredit)?></th>
    </tr>
  </table>
</div>

<?php if ($isBalanced): ?>
  <div class=msg>Neraca Saldo Seimbang.</div>
<?php else: ?>
  <div class=msg>Tidak Seimbang: Selisih <?=rp($totalDebit - $totalKredit)?></div>
<?php endif ?>