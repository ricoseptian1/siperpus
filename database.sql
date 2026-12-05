CREATE DATABASE IF NOT EXISTS e_pustaka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;mysql
USE e_pustaka;

DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS admin;

CREATE TABLE admin (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 nama VARCHAR(100) NOT NULL
);
INSERT INTO admin(username,password,nama) VALUES('admin','$2y$12$kUoma6x6pFjX1vpJ.By96u8a8RRK.FztpPzW9YCnJL6vp5qJ6.g9u','Administrator');

CREATE TABLE kategori (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(80) NOT NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO kategori(nama) VALUES ('Fiksi'),('Fantasi'),('Pengembangan Diri'),('Novel Sejarah'),('Pendidikan');

CREATE TABLE buku (
 id INT AUTO_INCREMENT PRIMARY KEY,
 judul VARCHAR(150) NOT NULL,
 penulis VARCHAR(100) NOT NULL,
 kategori VARCHAR(80) NOT NULL,
 stok INT NOT NULL DEFAULT 0,
 tahun YEAR NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO buku(judul,penulis,kategori,stok,tahun) VALUES
('Laskar Pelangi','Andrea Hirata','Fiksi',8,2005),
('Bumi','Tere Liye','Fantasi',6,2014),
('Filosofi Teras','Henry Manampiring','Pengembangan Diri',5,2018),
('Laut Bercerita','Leila S. Chudori','Novel Sejarah',4,2017),
('Negeri 5 Menara','Ahmad Fuadi','Fiksi',7,2009),
('Atomic Habits','James Clear','Pengembangan Diri',5,2018);

CREATE TABLE anggota (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL,
 kelas VARCHAR(50) NOT NULL,
 telp VARCHAR(30),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO anggota(nama,kelas,telp) VALUES
('Ahmad Fauzi','VI A','081234567890'),('Siti Rahma','VI B','081234567891'),('Budi Santoso','V A','081234567892'),('Dewi Lestari','V B','081234567893'),('Yusuf Mansur','IV A','081234567894');

CREATE TABLE peminjaman (
 id INT AUTO_INCREMENT PRIMARY KEY,
 buku_id INT NOT NULL,
 anggota_id INT NOT NULL,
 tgl_pinjam DATE NOT NULL,
 tgl_kembali DATE NOT NULL,
 tanggal_dikembalikan DATE NULL,
 status ENUM('Dipinjam','Kembali','Terlambat') NOT NULL DEFAULT 'Dipinjam',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(buku_id) REFERENCES buku(id) ON DELETE RESTRICT,
 FOREIGN KEY(anggota_id) REFERENCES anggota(id) ON DELETE RESTRICT
);
INSERT INTO peminjaman(buku_id,anggota_id,tgl_pinjam,tgl_kembali,status) VALUES
(2,1,'2026-09-28','2026-10-05','Dipinjam'),
(1,2,'2026-09-25','2026-09-30','Terlambat'),
(3,3,'2026-09-30','2026-10-07','Dipinjam');
