-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-12-2026 a las 01:52:49
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `bd_ferreteria`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id_categoria` int(11) NOT NULL,
  `nombre_categoria` varchar(80) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id_categoria`, `nombre_categoria`, `descripcion`) VALUES
(1, 'Construccion', 'Cementos, agregados, fierros y ladrillos'),
(2, 'Gasfiteria', 'Tuberias PVC, conexiones, llaves y valvulas'),
(3, 'Electricidad', 'Cables, interruptores, cintas y luminarias'),
(4, 'Herramientas', 'Herramientas manuales, discos y accesorios'),
(5, 'Pintura', 'Pinturas, esmaltes, brochas y rodillos');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_inventario`
--

CREATE TABLE `movimientos_inventario` (
  `id_movimiento` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `id_tipo` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `cantidad` int(11) NOT NULL,
  `fecha_movimiento` datetime NOT NULL DEFAULT current_timestamp(),
  `observacion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movimientos_inventario`
--

INSERT INTO `movimientos_inventario` (`id_movimiento`, `id_producto`, `id_tipo`, `id_usuario`, `cantidad`, `fecha_movimiento`, `observacion`) VALUES
(1, 1, 1, 1, 50, '2026-11-10 09:15:00', 'Compra inicial Factura F001-102'),
(2, 1, 2, 2, 5, '2026-11-12 16:40:00', 'Venta al contado Boleta B001-215'),
(3, 2, 1, 1, 75, '2026-11-14 11:00:00', 'Ingreso de almacen Guia G002-088'),
(4, 2, 2, 2, 15, '2026-11-18 17:20:00', 'Despacho obra local Boleta B001-249'),
(5, 3, 2, 2, 16, '2026-11-20 10:30:00', 'Venta mostrador Boleta B001-270'),
(6, 4, 1, 1, 12, '2026-11-21 08:45:00', 'Compra Factura F001-140'),
(7, 5, 1, 1, 20, '2026-11-21 09:10:00', 'Compra Factura F001-141'),
(8, 6, 1, 1, 80, '2026-11-22 10:00:00', 'Ingreso de almacen Guia G003-010'),
(9, 7, 2, 2, 2, '2026-11-22 15:30:00', 'Venta mostrador Boleta B001-301'),
(10, 8, 1, 1, 25, '2026-11-23 09:00:00', 'Compra Factura F001-155'),
(14, 9, 1, 1, 10, '2026-11-30 19:37:26', 'Prueba'),
(15, 9, 2, 1, 2, '2026-11-30 19:38:20', 'Prueba');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `id_proveedor` int(11) NOT NULL,
  `codigo_sku` varchar(30) NOT NULL,
  `nombre_producto` varchar(120) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id_producto`, `id_categoria`, `id_proveedor`, `codigo_sku`, `nombre_producto`, `precio_unitario`, `stock_actual`, `stock_minimo`) VALUES
(1, 1, 1, 'FER-CEM-001', 'Cemento Portland Tipo I 42.5 kg', 28.50, 45, 10),
(2, 2, 2, 'FER-TUB-002', 'Tubo PVC Agua 1/2 pulgada x 5m', 12.00, 60, 15),
(3, 2, 2, 'FER-COD-003', 'Codo PVC 90 grados 1/2 pulgada', 1.50, 4, 20),
(4, 3, 3, 'FER-CAB-004', 'Cable THW 14 AWG Rollo 100m', 135.00, 12, 5),
(5, 3, 3, 'FER-INT-005', 'Interruptor Simple Empotrar', 8.90, 3, 10),
(6, 4, 1, 'FER-DIS-006', 'Disco de Corte Metal 4.5 pulgadas', 4.50, 80, 25),
(7, 4, 1, 'FER-MAR-007', 'Martillo de Una Mango Fibra 16 oz', 22.00, 18, 6),
(8, 5, 4, 'FER-PIN-008', 'Pintura Latex Blanco 1 galon', 39.90, 25, 8),
(9, 5, 4, 'FER-BRO-009', 'Brocha de Cerda 3 pulgadas', 7.50, 14, 10);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id_proveedor` int(11) NOT NULL,
  `ruc_dni` varchar(20) NOT NULL,
  `razon_social` varchar(120) NOT NULL,
  `telefono` varchar(25) DEFAULT NULL,
  `contacto` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id_proveedor`, `ruc_dni`, `razon_social`, `telefono`, `contacto`) VALUES
(1, '20512345678', 'Distribuidora Ferretera del Norte S.A.C.', '987654321', 'Carlos Mendoza'),
(2, '20601928374', 'Comercializadora PVC y Conexiones E.I.R.L.', '945112233', 'Lucia Paredes'),
(3, '10456789123', 'Ferreteria Industrial Lima S.A.', '912334455', 'Jorge Quispe'),
(4, '20487766551', 'Pinturas y Acabados Andinos S.A.C.', '998877665', 'Rosa Salazar');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_movimiento`
--

CREATE TABLE `tipos_movimiento` (
  `id_tipo` int(11) NOT NULL,
  `nombre_tipo` varchar(30) NOT NULL,
  `efecto_stock` tinyint(4) NOT NULL COMMENT '1 = suma stock, -1 = resta stock'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_movimiento`
--

INSERT INTO `tipos_movimiento` (`id_tipo`, `nombre_tipo`, `efecto_stock`) VALUES
(1, 'ENTRADA', 1),
(2, 'SALIDA', -1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre_completo` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `correo` varchar(120) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('administrador','vendedor') NOT NULL DEFAULT 'vendedor',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `ultimo_acceso` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_completo`, `usuario`, `correo`, `password_hash`, `rol`, `activo`, `fecha_creacion`, `ultimo_acceso`) VALUES
(1, 'Administrador General', 'admin', 'admin@ferreteria.local', '$2y$10$8qx43VtpNSo0FYZjNLSmJuoaUYmVzFzMXYJ8PeTjTJpmwT9X8sdnu', 'administrador', 1, '2026-11-23 21:16:53', '2026-11-30 19:05:54'),
(2, 'Vendedor de Mostrador', 'vendedor', 'vendedor@ferreteria.local', '$2y$10$rf3glht48f7JFbTaCNKId.fcDfdp6chajDfMUcvX31rv//wrU4aSm', 'vendedor', 1, '2026-11-23 21:16:53', '2026-11-30 19:05:40');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `nombre_categoria` (`nombre_categoria`);

--
-- Indices de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD PRIMARY KEY (`id_movimiento`),
  ADD KEY `fk_mov_producto` (`id_producto`),
  ADD KEY `fk_mov_tipo` (`id_tipo`),
  ADD KEY `fk_mov_usuario` (`id_usuario`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `codigo_sku` (`codigo_sku`),
  ADD KEY `fk_productos_categoria` (`id_categoria`),
  ADD KEY `fk_productos_proveedor` (`id_proveedor`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id_proveedor`),
  ADD UNIQUE KEY `ruc_dni` (`ruc_dni`);

--
-- Indices de la tabla `tipos_movimiento`
--
ALTER TABLE `tipos_movimiento`
  ADD PRIMARY KEY (`id_tipo`),
  ADD UNIQUE KEY `nombre_tipo` (`nombre_tipo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  MODIFY `id_movimiento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id_proveedor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `tipos_movimiento`
--
ALTER TABLE `tipos_movimiento`
  MODIFY `id_tipo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `fk_mov_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_mov_tipo` FOREIGN KEY (`id_tipo`) REFERENCES `tipos_movimiento` (`id_tipo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `fk_productos_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_productos_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
