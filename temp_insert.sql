-- Insert a completed order and a review for testing
START TRANSACTION;
INSERT INTO orderperbaikan (nama,hp,layananperbaikan,merk,jenisperbaikan,harga,tanggal,waktu,alamat,status,teknisi)
VALUES ('TestUser','0812345678','TV','Sony','Perbaikan layar',100000,'2026-06-27','10:00','Test Address','Completed','testteknisi');
SET @last = LAST_INSERT_ID();
INSERT INTO ulasan (order_id,pelanggan,teknisi,rating,review,created_at)
VALUES (@last,'TestUser','testteknisi',5,'Ulasan test otomatis',NOW());
COMMIT;
SELECT 'DONE' as status;
