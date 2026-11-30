CREATE DATABASE IF NOT EXISTS db_akuntansi;

USE db_akuntansi;

CREATE TABLE user(
 id_user VARCHAR(10) PRIMARY KEY NOT NULL,
 username VARCHAR(255) NOT NULL,
 nama VARCHAR(255),
 password VARCHAR(255) NOT NULL,
 role ENUM('admin', 'user') NOT NULL
);

CREATE TABLE satuan(
  id_satuan VARCHAR(10) PRIMARY KEY NOT NULL,
  nama_satuan VARCHAR(255) NOT NULL
);

CREATE TABLE kategori(
  id_kategori VARCHAR(10) PRIMARY KEY NOT NULL,
  nama_kategori VARCHAR(255) NOT NULL
);

CREATE TABLE barang(
  id_barang VARCHAR(10) PRIMARY KEY NOT NULL,
  kode_barang VARCHAR(255) NOT NULL,
  nama_barang VARCHAR(255) NOT NULL,
  harga_jual FLOAT NOT NULL,
  harga_beli FLOAT NOT NULL,
  stok_minimum INT,
  id_kategori VARCHAR(10) NOT NULL,
  id_satuan VARCHAR(10) NOT NULL
);

CREATE TABLE stok(
  id_stok VARCHAR(10) PRIMARY KEY NOT NULL,
  jumlah_stok INT NOT NULL,
  id_referensi VARCHAR(10) NOT NULL,
  jenis_referensi VARCHAR(255) NOT NULL,
  jenis_barang VARCHAR(255) NOT NULL,
  tanggal DATE,
  id_barang VARCHAR(10) NOT NULL
);

CREATE TABLE penyesuaian_stok(
  id_penyesuaian VARCHAR(10) PRIMARY KEY NOT NULL,
  tanggal DATE,
  stok_fisik INT,
  stok_sistem INT,
  id_barang VARCHAR(10) NOT NULL,
  id_user VARCHAR(10) NOT NULL
);

CREATE TABLE supplier(
  id_supplier VARCHAR(10) PRIMARY KEY NOT NULL,
  nama_supplier VARCHAR(255) NOT NULL,
  no_telepon VARCHAR(16) NOT NULL,
  alamat VARCHAR(255) NOT NULL
);

CREATE TABLE periode(
  id_periode VARCHAR(10) PRIMARY KEY NOT NULL,
  nama_periode VARCHAR(255) NOT NULL,
  tanggal_mulai DATE,
  tanggal_selesai DATE,
  status VARCHAR(255) NOT NULL
);

CREATE TABLE jurnal(
  id_jurnal VARCHAR(10) PRIMARY KEY NOT NULL,
  no_jurnal VARCHAR(20) NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  id_referensi VARCHAR(10) NOT NULL,
  jenis_referensi VARCHAR(255) NOT NULL,
  id_periode VARCHAR(10) NOT NULL,
  id_user VARCHAR(10) NOT NULL
);

CREATE TABLE akun(
  id_akun VARCHAR(10) PRIMARY KEY NOT NULL,
  kode_akun VARCHAR(10) NOT NULL,
  nama_akun VARCHAR(255),
  tipe VARCHAR(20) NOT NULL
);

CREATE TABLE detail_jurnal(
  id_detail VARCHAR(10) PRIMARY KEY NOT NULL,
  id_jurnal VARCHAR(10) NOT NULL,
  debit FLOAT,
  kredit FLOAT,
  id_akun VARCHAR(10) NOT NULL
);

CREATE TABLE transaksi(
  id_transaksi VARCHAR(10) PRIMARY KEY NOT NULL,
  no_faktur VARCHAR(10) NOT NULL,
  tanggal_transaksi DATE,
  jenis_transaksi VARCHAR(255) NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  id_user VARCHAR(10) NOT NULL,
  id_supplier VARCHAR(10) NOT NULL
);

CREATE TABLE detail_transaksi(
  id_detailTransaksi VARCHAR(10) PRIMARY KEY NOT NULL,
  harga FLOAT NOT NULL,
  jumlah FLOAT NOT NULL,
  hpp FLOAT,
  id_transaksi VARCHAR(10) NOT NULL,
  id_barang VARCHAR(10) NOT NULL
);

-- FOREIGN KEY CONSTRAINTS

-- barang
ALTER TABLE barang
  ADD CONSTRAINT fk_barang_kategori
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_barang_satuan
    FOREIGN KEY (id_satuan) REFERENCES satuan(id_satuan)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- stok
ALTER TABLE stok
  ADD CONSTRAINT fk_stok_barang
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- penyesuaian_stok
ALTER TABLE penyesuaian_stok
  ADD CONSTRAINT fk_penyesuaian_barang
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_penyesuaian_user
    FOREIGN KEY (id_user) REFERENCES user(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- jurnal
ALTER TABLE jurnal
  ADD CONSTRAINT fk_jurnal_periode
    FOREIGN KEY (id_periode) REFERENCES periode(id_periode)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_jurnal_user
    FOREIGN KEY (id_user) REFERENCES user(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- detail_jurnal
ALTER TABLE detail_jurnal
  ADD CONSTRAINT fk_detailjurnal_jurnal
    FOREIGN KEY (id_jurnal) REFERENCES jurnal(id_jurnal)
    ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_detailjurnal_akun
    FOREIGN KEY (id_akun) REFERENCES akun(id_akun)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- transaksi
ALTER TABLE transaksi
  ADD CONSTRAINT fk_transaksi_user
    FOREIGN KEY (id_user) REFERENCES user(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_transaksi_supplier
    FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- detail_transaksi
ALTER TABLE detail_transaksi
  ADD CONSTRAINT fk_detailtransaksi_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_detailtransaksi_barang
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- tambahan
USE db_akuntansi;

-- akun: kelompok, jenis beban, saldo normal (dibutuhkan Daftar Akun & laporan)
ALTER TABLE akun
  ADD COLUMN kelompok VARCHAR(30) NOT NULL DEFAULT 'Aktiva Lancar',
  ADD COLUMN jenis_beban VARCHAR(50) NULL,
  ADD COLUMN saldo_normal ENUM('debit','kredit') NOT NULL DEFAULT 'debit';

-- jurnal: tanggal & jenis (umum / penyesuaian / saldo_awal)
ALTER TABLE jurnal
  ADD COLUMN tanggal DATE NOT NULL,
  ADD COLUMN jenis ENUM('umum','penyesuaian','saldo_awal') NOT NULL DEFAULT 'umum';

CREATE TABLE hutang_piutang(
  id_hp VARCHAR(10) PRIMARY KEY NOT NULL,
  jenis ENUM('hutang','piutang') NOT NULL,
  nama VARCHAR(255) NOT NULL,
  tanggal DATE NOT NULL,
  debit DOUBLE NOT NULL DEFAULT 0,
  kredit DOUBLE NOT NULL DEFAULT 0
);

CREATE TABLE aset(
  id_aset VARCHAR(10) PRIMARY KEY NOT NULL,
  nama_aset VARCHAR(255) NOT NULL,
  tanggal_perolehan DATE NOT NULL,
  unit INT NOT NULL DEFAULT 1,
  umur_manfaat INT NOT NULL,
  harga_perolehan DOUBLE NOT NULL,
  penyusutan_bulanan DOUBLE NOT NULL
);

CREATE TABLE merek(
  id_merek VARCHAR(10) PRIMARY KEY NOT NULL,
  id_barang VARCHAR(10) NOT NULL,
  nama_merek VARCHAR(255) NOT NULL,
  CONSTRAINT fk_merek_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE CASCADE
);

INSERT INTO satuan VALUES ('S001','Pcs'),('S002','Box'),('S003','Kg');

INSERT INTO akun (id_akun,kode_akun,nama_akun,tipe,kelompok,jenis_beban,saldo_normal) VALUES
('A001','1-100','Kas','Aset','Aktiva Lancar',NULL,'debit'),
('A002','1-110','Piutang Usaha','Aset','Aktiva Lancar',NULL,'debit'),
('A003','1-120','Persediaan Barang Dagang','Aset','Aktiva Lancar',NULL,'debit'),
('A004','1-200','Peralatan','Aset','Aktiva Tetap',NULL,'debit'),
('A005','1-210','Akumulasi Penyusutan Peralatan','Aset','Aktiva Tetap',NULL,'kredit'),
('A006','2-100','Hutang Usaha','Kewajiban','Kewajiban Lancar',NULL,'kredit'),
('A007','2-200','Hutang Jangka Panjang','Kewajiban','Kewajiban Lainnya',NULL,'kredit'),
('A008','3-100','Modal Pemilik','Modal','Modal',NULL,'kredit'),
('A009','4-100','Pendapatan Penjualan','Pendapatan','Pendapatan',NULL,'kredit'),
('A010','4-200','Pendapatan Jasa','Pendapatan','Pendapatan',NULL,'kredit'),
('A011','5-100','Harga Pokok Penjualan','Beban','Beban','Beban Pokok','debit'),
('A012','5-200','Beban Gaji','Beban','Beban','Beban Operasional','debit'),
('A013','5-300','Beban Listrik, Air dan Telepon','Beban','Beban','Beban Operasional','debit'),
('A014','5-400','Beban Penyusutan','Beban','Beban','Beban Non-Kas','debit');
