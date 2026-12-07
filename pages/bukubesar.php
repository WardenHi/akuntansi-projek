<?php
[$dari, $sampai] = rng(); // date filter, config, set dari and sampai

/* ---------- Opening balance per account (everything before $dari) ---------- */
$dayBefore = date('Y-m-d', strtotime("$dari -1 day"));
$opening   = [];
foreach (tb('1900-01-01', $dayBefore) as $row) {
    $opening[$row['id_akun']] = sal($row);
}

/* ---------- Transactions in the period, grouped by account ---------- */
$byAccount = [];
$transactions = q("
    SELECT j.tanggal, j.keterangan, d.debit, d.kredit, d.id_akun
    FROM detail_jurnal d
    JOIN jurnal j ON j.id_jurnal = d.id_jurnal
    WHERE j.tanggal BETWEEN ? AND ?
    ORDER BY j.tanggal, j.id_jurnal
", [$dari, $sampai]);
foreach ($transactions as $t) {
    $byAccount[$t['id_akun']][] = $t;
}
?>

<?php foreach (q("SELECT * FROM akun ORDER BY kode_akun") as $account):
    $balance = $opening[$account['id_akun']] ?? 0;
    $entries = $byAccount[$account['id_akun']] ?? [];

    // Skip accounts with no activity and no opening balance
    if (!$entries && !$balance) continue;
?>
<div class=card>
  <b><?=h($account['kode_akun'] . ' ' . $account['nama_akun'])?></b>
  <table>
    <tr>
      <th>Tanggal</th><th>Transaksi</th>
      <th class=n>Debit</th><th class=n>Kredit</th><th class=n>Saldo</th>
    </tr>

    <?php if ($balance): ?>
    <tr>
      <td><?=h($dari)?></td><td>Saldo Awal Periode</td>
      <td></td><td></td><td class=n><?=rp($balance)?></td>
    </tr>
    <?php endif ?>

    <?php foreach ($entries as $e):
        // Running balance follows the account's normal side
        $balance += ($account['saldo_normal'] == 'debit')
            ? $e['debit'] - $e['kredit']
            : $e['kredit'] - $e['debit'];
    ?>
    <tr>
      <td><?=h($e['tanggal'])?></td>
      <td><?=h($e['keterangan'])?></td>
      <td class=n><?=rp($e['debit'])?></td>
      <td class=n><?=rp($e['kredit'])?></td>
      <td class=n><?=rp($balance)?></td>
    </tr>
    <?php endforeach ?>
  </table>
</div>
<?php endforeach;