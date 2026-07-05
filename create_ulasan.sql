CREATE TABLE IF NOT EXISTS ulasan (
  id int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id int(11) NOT NULL,
  pelanggan varchar(100) NOT NULL,
  teknisi varchar(100) NOT NULL,
  rating tinyint(1) NOT NULL,
  review text,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
