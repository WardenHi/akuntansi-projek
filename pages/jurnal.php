<?php
// ---------- Handle the journal form ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Keep only rows that have an account and a debit or kredit amount
        $lines = [];
        foreach ($_POST['akun'] as $i => $akun) {
            $debit  = (float)($_POST['d'][$i] ?? 0);
            $kredit = (float)($_POST['k'][$i] ?? 0);
            if ($akun && ($debit > 0 || $kredit > 0)) {
                $lines[] = [$debit, $kredit, $akun];
            }
        }
        post_jurnal($_POST['tgl'], $_POST['ket'], $_POST['jenis'], $lines);
        flash('Jurnal tersimpan.');
    } catch (Exception $e) {
        flash($e->getMessage());
    }
    header('Location: ?p=jurnal');
    exit;
}

// + One blank input row
$accountOptions = '';
foreach (q("SELECT id_akun,kode_akun,nama_akun FROM akun ORDER BY kode_akun") as $a) {
    $accountOptions .= '<option value="' . $a['id_akun'] . '">' . h($a['kode_akun'] . ' ' . $a['nama_akun']) . '</option>';
}

$rowHtml = "<tr>"
         . "<td><select name='akun[]'><option value=''>- pilih akun -</option>$accountOptions</select></td>"
         . "<td><input type=number step=any min=0 name='d[]'></td>"
         . "<td><input type=number step=any min=0 name='k[]'></td>"
         . "</tr>";
?>

<p>
  <a class=btn href="?p=jurnal&add=umum">Tambah jurnal</a>
  <a class=btn href="?p=jurnal&add=penyesuaian">Tambah penyesuaian</a>
</p>

<?php if (isset($_GET['add'])):
    $journalType = ($_GET['add'] == 'penyesuaian') ? 'penyesuaian' : 'umum';
    $formTitle   = ($journalType == 'umum') ? 'Tambah jurnal' : 'Tambah penyesuaian';
?>
<form method=post class=card>
  <b><?=$formTitle?></b>
  <input type=hidden name=jenis value=<?=$journalType?>>

  <div class=grid style="margin:8px 0">
    <label>Tanggal<input type=date name=tgl value="<?=date('Y-m-d')?>" required></label>
    <label>Rincian transaksi<input name=ket size=40 required></label>
  </div>

  <table>
    <thead><tr><th>Akun</th><th>Debit</th><th>Kredit</th></tr></thead>
    <tbody id=rows><?=$rowHtml?><?=$rowHtml?></tbody>
  </table>

  <p>
    <button type=button data-r="<?=h($rowHtml)?>"
            onclick="rows.insertAdjacentHTML('beforeend', this.dataset.r)">Tambah baris</button>
    <button>Simpan jurnal</button>
  </p>
</form>
<?php endif ?>

<?php
// Journal list for period
[$dari, $sampai] = rng();

$entries = q("
    SELECT j.tanggal, j.no_jurnal, j.keterangan, j.jenis, a.nama_akun, d.debit, d.kredit
    FROM detail_jurnal d
    JOIN jurnal j ON j.id_jurnal = d.id_jurnal
    JOIN akun a   ON a.id_akun   = d.id_akun
    WHERE j.tanggal BETWEEN ? AND ?
    ORDER BY j.tanggal, j.no_jurnal, d.debit DESC
", [$dari, $sampai]);

$lastNo = '';
$totalDebit = $totalKredit = 0;
?>

<div class=card>
  <table>
    <tr>
      <th>Tanggal</th><th>Nama Akun dan Transaksi</th>
      <th class=n>Debit</th><th class=n>Kredit</th>
    </tr>

    <?php foreach ($entries as $r):
        $totalDebit  += $r['debit'];
        $totalKredit += $r['kredit'];
    ?>

      <?php if ($r['no_jurnal'] != $lastNo): $lastNo = $r['no_jurnal']; ?>
      <tr class=hd>
        <td><?=h($r['tanggal'])?></td>
        <td colspan=3>
          <b><?=h($r['keterangan'])?></b>
          <small><?=h($r['no_jurnal'])?><?=($r['jenis'] == 'penyesuaian') ? ' (penyesuaian)' : ''?></small>
        </td>
      </tr>
      <?php endif ?>

      <tr>
        <td></td>
        <td<?=($r['kredit'] > 0) ? ' class=ind' : ''?>><?=h($r['nama_akun'])?></td>
        <td class=n><?=($r['debit']  > 0) ? rp($r['debit'])  : ''?></td>
        <td class=n><?=($r['kredit'] > 0) ? rp($r['kredit']) : ''?></td>
      </tr>

    <?php endforeach ?>

    <tr>
      <th colspan=2>Total</th>
      <th class=n><?=rp($totalDebit)?></th>
      <th class=n><?=rp($totalKredit)?></th>
    </tr>
  </table>
</div>