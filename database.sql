-- Sisa Baik. Di shared hosting, hapus 2 baris CREATE DATABASE dan USE.
CREATE DATABASE IF NOT EXISTS sisabaik CHARACTER SET utf8mb4;
USE sisabaik;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','donatur','pembeli') NOT NULL DEFAULT 'pembeli',
  status ENUM('menunggu','aktif','ditolak','blokir') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE,
  deskripsi VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE menus (
  id INT AUTO_INCREMENT PRIMARY KEY,
  donatur_id INT NOT NULL,
  nama VARCHAR(120) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  harga INT NOT NULL DEFAULT 0,
  toko VARCHAR(120) NOT NULL,
  jarak_km DECIMAL(3,1) NOT NULL DEFAULT 0,
  deskripsi VARCHAR(255) NOT NULL,
  keterangan TEXT NOT NULL,
  stok INT NOT NULL DEFAULT 1,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  expires_at DATETIME NOT NULL,
  gambar VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (donatur_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  menu_id INT NOT NULL,
  buyer_id INT NOT NULL,
  qty INT NOT NULL,
  total INT NOT NULL,
  status ENUM('menunggu','diproses','siap','selesai','batal') NOT NULL DEFAULT 'menunggu',
  kode_ambil VARCHAR(8) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (menu_id) REFERENCES menus(id),
  FOREIGN KEY (buyer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE favorites (
  user_id INT NOT NULL,
  menu_id INT NOT NULL,
  PRIMARY KEY (user_id, menu_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun contoh, semua passwordnya: password123
INSERT INTO users (id, username, nama, email, password, role) VALUES
(1,'admin','Admin Sisa Baik','admin@sisabaik.id','$2y$10$w10hyOD2Q/5lo.I5YydLGeLQ7BIRLIQItx5jyzJvGVn9aEdeTvHd.','admin'),
(2,'geprek77','Geprek 77','geprek77@mail.com','$2y$10$w10hyOD2Q/5lo.I5YydLGeLQ7BIRLIQItx5jyzJvGVn9aEdeTvHd.','donatur'),
(3,'dewi','Dewi Lestari','dewi@mail.com','$2y$10$w10hyOD2Q/5lo.I5YydLGeLQ7BIRLIQItx5jyzJvGVn9aEdeTvHd.','pembeli');

INSERT INTO categories (nama, deskripsi) VALUES
('makanan','Nasi, lauk, dan makanan berat'),('minuman','Teh, kopi, jus'),
('camilan','Roti, kue, gorengan'),('paketan','Paket hemat');

INSERT INTO menus (donatur_id,nama,kategori,harga,toko,jarak_km,deskripsi,keterangan,stok,expires_at,gambar) VALUES
(2,'Ayam Goreng','makanan',0,'Geprek 77',0.8,'Ayam goreng renyah.','Sisa produksi hari ini.',6,NOW() + INTERVAL 7 DAY,'img/ayam.jpg'),
(2,'Nasi Kandar','makanan',8000,'Geprek 77',1.1,'Nasi hangat dengan lauk.','Porsi surplus hari ini.',4,NOW() + INTERVAL 7 DAY,'img/nasikandar.jpg');
