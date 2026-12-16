CREATE DATABASE IF NOT EXISTS TIENDA CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE TIENDA;

CREATE TABLE IF NOT EXISTS PRODUCTO (
 id_producto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100) NOT NULL,
 descripcion VARCHAR(255) NOT NULL,
 precio DECIMAL(12,2) NOT NULL,
 stock INT UNSIGNED NOT NULL,
 CONSTRAINT chk_precio CHECK (precio > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CLIENTE (
 id_cliente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 direccion VARCHAR(220) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS COMPRA (
 id_compra INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cantidad INT UNSIGNED NOT NULL,
 total DECIMAL(12,2) NOT NULL,
 fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 id_producto INT UNSIGNED NOT NULL,
 id_cliente INT UNSIGNED NOT NULL,
 CONSTRAINT fk_compra_producto FOREIGN KEY (id_producto) REFERENCES PRODUCTO(id_producto),
 CONSTRAINT fk_compra_cliente FOREIGN KEY (id_cliente) REFERENCES CLIENTE(id_cliente),
 CONSTRAINT chk_cantidad CHECK (cantidad > 0),
 CONSTRAINT chk_total CHECK (total > 0)
) ENGINE=InnoDB;

-- Ejecutar una sola vez en una base de demostración vacía.
INSERT INTO PRODUCTO (nombre,descripcion,precio,stock) VALUES
('Audífonos Bluetooth','Audífonos inalámbricos recargables',15990,15),
('Teclado mecánico','Teclado USB retroiluminado',24990,20),
('Mouse ergonómico','Mouse óptico para oficina',12990,25);

INSERT INTO CLIENTE (nombre,email,direccion) VALUES
('Camila Rojas','camila.ejemplo@correo.test','Los Andes, Chile'),
('Diego Soto','diego.ejemplo@correo.test','San Felipe, Chile'),
('Valentina Pérez','valentina.ejemplo@correo.test','Putaendo, Chile');

-- Diez compras históricas: 4 de Camila, 4 de Diego, 2 de Valentina.
INSERT INTO COMPRA (cantidad,total,fecha,id_producto,id_cliente) VALUES
(1,15990,'2026-11-01 10:00:00',1,1),
(1,24990,'2026-11-02 11:00:00',2,1),
(2,25980,'2026-11-03 12:00:00',3,1),
(1,15990,'2026-11-04 13:00:00',1,1),
(1,12990,'2026-11-05 09:30:00',3,2),
(2,49980,'2026-11-06 10:20:00',2,2),
(1,15990,'2026-11-07 14:15:00',1,2),
(1,24990,'2026-11-08 15:00:00',2,2),
(2,25980,'2026-11-09 16:00:00',3,3),
(1,15990,'2026-11-10 17:00:00',1,3);

-- Los saldos resultan de restar 4, 4 y 5 unidades, respectivamente.
UPDATE PRODUCTO SET stock = CASE id_producto
 WHEN 1 THEN 11 WHEN 2 THEN 16 WHEN 3 THEN 20 END
WHERE id_producto IN (1,2,3);

SELECT * FROM PRODUCTO ORDER BY id_producto;
SELECT * FROM CLIENTE ORDER BY id_cliente;
SELECT * FROM COMPRA ORDER BY id_compra;

SELECT c.nombre, c.email, COUNT(co.id_compra) AS numero_compras,
 SUM(co.total) AS monto_acumulado
FROM CLIENTE c INNER JOIN COMPRA co ON co.id_cliente=c.id_cliente
GROUP BY c.id_cliente,c.nombre,c.email
HAVING COUNT(co.id_compra)>2
ORDER BY numero_compras DESC,c.nombre;
