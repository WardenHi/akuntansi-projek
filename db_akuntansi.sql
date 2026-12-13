-- DROP DATABASE IF NOT EXISTS db_akuntansi;
-- CREATE DATABASE IF NOT EXISTS db_akuntansi;
-- DROP DATABASE IF NOT EXISTS db_akuntansi;
-- CREATE DATABASE IF NOT EXISTS db_akuntansi;

USE db_akuntansi;

CREATE TABLE user(
 id_user VARCHAR(10) PRIMARY KEY NOT NULL,
 username VARCHAR(255) NOT NULL,
 nama VARCHAR(255),
 password VARCHAR(255) NOT NULL,
 role ENUM('admin', 'user') NOT NULL
);

-- CREATE TABLE jenis_barang(
--   id_jenis   VARCHAR(10)  PRIMARY KEY NOT NULL,
--   nama_jenis VARCHAR(255) NOT NULL
-- );

CREATE TABLE jenis_barang(
  id_jenis   VARCHAR(10)  PRIMARY KEY NOT NULL,
  nama_jenis VARCHAR(255) NOT NULL
);

CREATE TABLE merek(
  id_merek   VARCHAR(10)  PRIMARY KEY NOT NULL,
  nama_merek VARCHAR(255) NOT NULL
);

CREATE TABLE supplier(
  id_supplier   VARCHAR(10)  PRIMARY KEY NOT NULL,
  nama_supplier VARCHAR(255) NOT NULL
);

-- CREATE TABLE merek(
--   id_merek   VARCHAR(10)  PRIMARY KEY NOT NULL,
--   nama_merek VARCHAR(255) NOT NULL
-- );
CREATE TABLE barang(
  id_barang VARCHAR(10) PRIMARY KEY NOT NULL,
  kode_barang VARCHAR(255) NOT NULL,
  nama_barang VARCHAR(255) NOT NULL,
  harga_jual FLOAT NOT NULL,
  harga_beli FLOAT NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  stok_minimum INT,
  -- id_kategori VARCHAR(10) NOT NULL,
  -- id_satuan VARCHAR(10) NOT NULL
  id_jenis VARCHAR(10) NOT NULL,
  id_merek VARCHAR(10) NOT NULL,
  CONSTRAINT fk_barang_jenis FOREIGN KEY (id_jenis) REFERENCES jenis_barang(id_jenis)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_barang_merek FOREIGN KEY (id_merek) REFERENCES merek(id_merek)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

-- CREATE TABLE stok(
--   id_stok VARCHAR(10) PRIMARY KEY NOT NULL,
--   jumlah_stok INT NOT NULL,
--   id_referensi VARCHAR(10) NOT NULL,
--   jenis_referensi VARCHAR(255) NOT NULL,
--   jenis_barang VARCHAR(255) NOT NULL,
--   tanggal DATE,
--   id_barang VARCHAR(10) NOT NULL
-- );

-- CREATE TABLE penyesuaian_stok(
--   id_penyesuaian VARCHAR(10) PRIMARY KEY NOT NULL,
--   tanggal DATE,
--   stok_fisik INT,
--   stok_sistem INT,
--   id_barang VARCHAR(10) NOT NULL,
--   id_user VARCHAR(10) NOT NULL
-- );

-- CREATE TABLE supplier(
--   id_supplier VARCHAR(10) PRIMARY KEY NOT NULL,
--   nama_supplier VARCHAR(255) NOT NULL,
--   no_telepon VARCHAR(16) NOT NULL,
--   alamat VARCHAR(255) NOT NULL
-- );

-- CREATE TABLE periode(
--   id_periode VARCHAR(10) PRIMARY KEY NOT NULL,
--   nama_periode VARCHAR(255) NOT NULL,
--   tanggal_mulai DATE,
--   tanggal_selesai DATE,
--   status VARCHAR(255) NOT NULL
-- );

CREATE TABLE akun(
  id_akun VARCHAR(10) PRIMARY KEY NOT NULL,
  kode_akun VARCHAR(10) NOT NULL,
  nama_akun VARCHAR(255) NOT NULL,
  tipe VARCHAR(20) NOT NULL,
  kelompok VARCHAR(30) NOT NULL DEFAULT 'Aktiva Lancar',
  jenis_beban VARCHAR(50) NULL,
  saldo_normal ENUM('debit', 'kredit') NOT NULL DEFAULT 'debit',
  debit FLOAT NOT NULL DEFAULT 0,
  kredit FLOAT NOT NULL DEFAULT 0
  debit DOUBLE NOT NULL DEFAULT 0,
  kredit DOUBLE NOT NULL DEFAULT 0,
);

CREATE TABLE jurnal(
  id_jurnal VARCHAR(10) PRIMARY KEY NOT NULL,
  tanggal DATE NOT NULL,
  jenis_jurnal ENUM('umum','penyesuaian','saldo_awal') NOT NULL DEFAULT 'umum',
  keterangan   VARCHAR(255) NOT NULL
);

CREATE TABLE detail_jurnal(
  id_detail VARCHAR(10) PRIMARY KEY NOT NULL,
  id_jurnal VARCHAR(10) NOT NULL,
  debit FLOAT NOT NULL DEFAULT 0,
  kredit FLOAT NOT NULL DEFAULT 0,
  id_akun VARCHAR(10) NOT NULL,
  CONSTRAINT fk_detailjurnal_jurnal FOREIGN KEY (id_jurnal) REFERENCES jurnal(id_jurnal)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detailjurnal_akun FOREIGN KEY (id_akun) REFERENCES akun(id_akun)
    ON UPDATE CASCADE ON DELETE RESTRICT

);

CREATE TABLE saldo_akun(
  id_saldo_akun VARCHAR(10) PRIMARY KEY NOT NULL,
  id_akun VARCHAR(10) NOT NULL,
  periode CHAR(7) NOT NULL,
  saldo_awal DOUBLE NOT NULL DEFAULT 0,
  saldo_akhir DOUBLE NOT NULL DEFAULT 0,
  UNIQUE KEY uq_saldoakun_akun_periode (id_akun, periode),
  CONSTRAINT fk_saldoakun_akun FOREIGN KEY (id_akun) REFERENCES akun(id_akun)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE pembelian(
  id_pembelian VARCHAR(10) PRIMARY KEY NOT NULL,
  tanggal DATE NOT NULL,
  total DOUBLE NOT NULL DEFAULT 0,
  pembayaran VARCHAR(50) NOT NULL,
  id_supplier VARCHAR(10) NOT NULL,
  id_jurnal VARCHAR(10) NOT NULL,
  UNIQUE KEY uq_pembelian_jurnal (id_jurnal),
  CONSTRAINT fk_pembelian_supplier FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pembelian_jurnal FOREIGN KEY (id_jurnal) REFERENCES jurnal(id_jurnal)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE detail_pembelian(
  id_detail_pembelian VARCHAR(10) PRIMARY KEY NOT NULL,
  id_pembelian VARCHAR(10) NOT NULL,
  id_barang VARCHAR(10) NOT NULL,
  jumlah INT NOT NULL,
  harga_beli DOUBLE NOT NULL,
  subtotal DOUBLE NOT NULL,
  CONSTRAINT fk_detailpembelian_pembelian FOREIGN KEY (id_pembelian) REFERENCES pembelian(id_pembelian)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detailpembelian_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE penjualan(
  id_penjualan   VARCHAR(10)  PRIMARY KEY NOT NULL,
  tanggal        DATE         NOT NULL,
  nama_pelanggan VARCHAR(255),
  total          DOUBLE       NOT NULL DEFAULT 0,
  pembayaran     VARCHAR(50)  NOT NULL,       -- assumed: payment method (e.g. tunai / kredit)
  id_jurnal      VARCHAR(10)  NOT NULL,
  UNIQUE KEY uq_penjualan_jurnal (id_jurnal),
  CONSTRAINT fk_penjualan_jurnal FOREIGN KEY (id_jurnal) REFERENCES jurnal(id_jurnal)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE detail_penjualan(
  id_detail_penjualan VARCHAR(10) PRIMARY KEY NOT NULL,
  id_penjualan VARCHAR(10) NOT NULL,
  id_barang VARCHAR(10) NOT NULL,
  jumlah INT NOT NULL,
  harga_jual DOUBLE NOT NULL,
  subtotal DOUBLE NOT NULL,
  hpp DOUBLE NULL,
  CONSTRAINT fk_detailpenjualan_penjualan FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detailpenjualan_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT
);

-- CREATE TABLE aset(
--   id_aset            VARCHAR(10) PRIMARY KEY NOT NULL,
--   nama_aset          VARCHAR(255) NOT NULL,
--   tanggal_perolehan  DATE NOT NULL,
--   unit               INT NOT NULL DEFAULT 1,
--   umur_manfaat       INT NOT NULL,
--   harga_perolehan    DOUBLE NOT NULL,
--   penyusutan_bulanan DOUBLE NOT NULL
-- );
-- CREATE TABLE hutang_piutang(
--   id_hp  VARCHAR(10) PRIMARY KEY NOT NULL,
--   jenis  ENUM('hutang','piutang') NOT NULL,
--   nama   VARCHAR(255) NOT NULL,
--   tanggal DATE NOT NULL,
--   debit  DOUBLE NOT NULL DEFAULT 0,
--   kredit DOUBLE NOT NULL DEFAULT 0
-- );

-- CREATE TABLE aset(
--   id_aset            VARCHAR(10) PRIMARY KEY NOT NULL,
--   nama_aset          VARCHAR(255) NOT NULL,
--   tanggal_perolehan  DATE NOT NULL,
--   unit               INT NOT NULL DEFAULT 1,
--   umur_manfaat       INT NOT NULL,
--   harga_perolehan    DOUBLE NOT NULL,
--   id_aset            VARCHAR(10) PRIMARY KEY NOT NULL,
--   nama_aset          VARCHAR(255) NOT NULL,
--   tanggal_perolehan  DATE NOT NULL,
--   unit               INT NOT NULL DEFAULT 1,
--   umur_manfaat       INT NOT NULL,
--   harga_perolehan    DOUBLE NOT NULL,
--   penyusutan_bulanan DOUBLE NOT NULL
-- );

-- CREATE TABLE transaksi(
--   id_transaksi VARCHAR(10) PRIMARY KEY NOT NULL,
--   no_faktur VARCHAR(10) NOT NULL,
--   tanggal_transaksi DATE,
--   jenis_transaksi VARCHAR(255) NOT NULL,
--   keterangan VARCHAR(255) NOT NULL,
--   id_user VARCHAR(10) NOT NULL,
--   id_supplier VARCHAR(10) NOT NULL
-- );

-- CREATE TABLE detail_transaksi(
--   id_detailTransaksi VARCHAR(10) PRIMARY KEY NOT NULL,
--   harga FLOAT NOT NULL,
--   jumlah FLOAT NOT NULL,
--   hpp FLOAT,
--   id_transaksi VARCHAR(10) NOT NULL,
--   id_barang VARCHAR(10) NOT NULL
-- );

-- SEEDER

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
 
-- -- FOREIGN KEY CONSTRAINTS

-- -- barang
-- ALTER TABLE barang
--   ADD CONSTRAINT fk_barang_kategori
--     FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
--     ON UPDATE CASCADE ON DELETE RESTRICT,
--   ADD CONSTRAINT fk_barang_satuan
--     FOREIGN KEY (id_satuan) REFERENCES satuan(id_satuan)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- stok
-- ALTER TABLE stok
--   ADD CONSTRAINT fk_stok_barang
--     FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- penyesuaian_stok
-- ALTER TABLE penyesuaian_stok
--   ADD CONSTRAINT fk_penyesuaian_barang
--     FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
--     ON UPDATE CASCADE ON DELETE RESTRICT,
--   ADD CONSTRAINT fk_penyesuaian_user
--     FOREIGN KEY (id_user) REFERENCES user(id_user)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- jurnal
-- ALTER TABLE jurnal
--   ADD CONSTRAINT fk_jurnal_periode
--     FOREIGN KEY (id_periode) REFERENCES periode(id_periode)
--     ON UPDATE CASCADE ON DELETE RESTRICT,
--   ADD CONSTRAINT fk_jurnal_user
--     FOREIGN KEY (id_user) REFERENCES user(id_user)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- detail_jurnal
-- ALTER TABLE detail_jurnal
--   ADD CONSTRAINT fk_detailjurnal_jurnal
--     FOREIGN KEY (id_jurnal) REFERENCES jurnal(id_jurnal)
--     ON UPDATE CASCADE ON DELETE CASCADE,
--   ADD CONSTRAINT fk_detailjurnal_akun
--     FOREIGN KEY (id_akun) REFERENCES akun(id_akun)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- transaksi
-- ALTER TABLE transaksi
--   ADD CONSTRAINT fk_transaksi_user
--     FOREIGN KEY (id_user) REFERENCES user(id_user)
--     ON UPDATE CASCADE ON DELETE RESTRICT,
--   ADD CONSTRAINT fk_transaksi_supplier
--     FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- detail_transaksi
-- ALTER TABLE detail_transaksi
--   ADD CONSTRAINT fk_detailtransaksi_transaksi
--     FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi)
--     ON UPDATE CASCADE ON DELETE CASCADE,
--   ADD CONSTRAINT fk_detailtransaksi_barang
--     FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
--     ON UPDATE CASCADE ON DELETE RESTRICT;

-- -- tambahan
-- USE db_akuntansi;

-- -- akun: kelompok, jenis beban, saldo normal (dibutuhkan Daftar Akun & laporan)
-- ALTER TABLE akun
--   ADD COLUMN kelompok VARCHAR(30) NOT NULL DEFAULT 'Aktiva Lancar',
--   ADD COLUMN jenis_beban VARCHAR(50) NULL,
--   ADD COLUMN saldo_normal ENUM('debit','kredit') NOT NULL DEFAULT 'debit';

-- -- jurnal: tanggal & jenis (umum / penyesuaian / saldo_awal)
-- ALTER TABLE jurnal
--   ADD COLUMN tanggal DATE NOT NULL,
--   ADD COLUMN jenis ENUM('umum','penyesuaian','saldo_awal') NOT NULL DEFAULT 'umum';

-- CREATE TABLE hutang_piutang(
--   id_hp VARCHAR(10) PRIMARY KEY NOT NULL,
--   jenis ENUM('hutang','piutang') NOT NULL,
--   nama VARCHAR(255) NOT NULL,
--   tanggal DATE NOT NULL,
--   debit DOUBLE NOT NULL DEFAULT 0,
--   kredit DOUBLE NOT NULL DEFAULT 0
-- );

-- CREATE TABLE aset(
--   id_aset VARCHAR(10) PRIMARY KEY NOT NULL,
--   nama_aset VARCHAR(255) NOT NULL,
--   tanggal_perolehan DATE NOT NULL,
--   unit INT NOT NULL DEFAULT 1,
--   umur_manfaat INT NOT NULL,
--   harga_perolehan DOUBLE NOT NULL,
--   penyusutan_bulanan DOUBLE NOT NULL
-- );

-- CREATE TABLE merek(
--   id_merek VARCHAR(10) PRIMARY KEY NOT NULL,
--   id_barang VARCHAR(10) NOT NULL,
--   nama_merek VARCHAR(255) NOT NULL,
--   CONSTRAINT fk_merek_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
--     ON UPDATE CASCADE ON DELETE CASCADE
-- );

-- INSERT INTO satuan VALUES ('S001','Pcs'),('S002','Box'),('S003','Kg');

-- INSERT INTO akun (id_akun,kode_akun,nama_akun,tipe,kelompok,jenis_beban,saldo_normal) VALUES
-- ('A001','1-100','Kas','Aset','Aktiva Lancar',NULL,'debit'),
-- ('A002','1-110','Piutang Usaha','Aset','Aktiva Lancar',NULL,'debit'),
-- ('A003','1-120','Persediaan Barang Dagang','Aset','Aktiva Lancar',NULL,'debit'),
-- ('A004','1-200','Peralatan','Aset','Aktiva Tetap',NULL,'debit'),
-- ('A005','1-210','Akumulasi Penyusutan Peralatan','Aset','Aktiva Tetap',NULL,'kredit'),
-- ('A006','2-100','Hutang Usaha','Kewajiban','Kewajiban Lancar',NULL,'kredit'),
-- ('A007','2-200','Hutang Jangka Panjang','Kewajiban','Kewajiban Lainnya',NULL,'kredit'),
-- ('A008','3-100','Modal Pemilik','Modal','Modal',NULL,'kredit'),
-- ('A009','4-100','Pendapatan Penjualan','Pendapatan','Pendapatan',NULL,'kredit'),
-- ('A010','4-200','Pendapatan Jasa','Pendapatan','Pendapatan',NULL,'kredit'),
-- ('A011','5-100','Harga Pokok Penjualan','Beban','Beban','Beban Pokok','debit'),
-- ('A012','5-200','Beban Gaji','Beban','Beban','Beban Operasional','debit'),
-- ('A013','5-300','Beban Listrik, Air dan Telepon','Beban','Beban','Beban Operasional','debit'),
-- ('A014','5-400','Beban Penyusutan','Beban','Beban','Beban Non-Kas','debit');
