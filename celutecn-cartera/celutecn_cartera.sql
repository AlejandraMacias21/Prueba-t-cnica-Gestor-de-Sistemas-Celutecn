-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 26-12-2026 a las 23:19:02
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `celutecn_cartera`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `creditos`
--

CREATE TABLE `creditos` (
  `id` int(10) UNSIGNED NOT NULL,
  `cedula` varchar(10) NOT NULL,
  `nombre_cliente` varchar(120) NOT NULL,
  `valor_equipo` int(11) NOT NULL,
  `cuota_inicial` int(11) NOT NULL,
  `monto_financiado` int(11) NOT NULL,
  `numero_cuotas` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `total_a_pagar` int(11) NOT NULL,
  `saldo_pendiente` int(11) NOT NULL,
  `estado` enum('Al día','En mora','Terminado') NOT NULL DEFAULT 'Al día'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `creditos`
--

INSERT INTO `creditos` (`id`, `cedula`, `nombre_cliente`, `valor_equipo`, `cuota_inicial`, `monto_financiado`, `numero_cuotas`, `fecha_inicio`, `total_a_pagar`, `saldo_pendiente`, `estado`) VALUES
(1, '1075248901', 'Laura Sofía Méndez', 1200000, 200000, 1000000, 6, '2026-12-01', 1120000, 1120000, 'Al día'),
(2, '1075248902', 'Andrés Felipe Rojas', 1800000, 300000, 1500000, 6, '2026-11-28', 1680000, 1400000, 'Al día'),
(3, '1075248903', 'Valentina Gómez Cruz', 950000, 150000, 800000, 4, '2026-12-10', 864000, 864000, 'Al día'),
(4, '1075248904', 'Sebastián Ortiz Ruiz', 2400000, 400000, 2000000, 6, '2026-10-28', 2240000, 1493334, 'Al día'),
(5, '1075248905', 'Camila Andrea Silva', 1500000, 300000, 1200000, 6, '2026-09-10', 1344000, 896000, 'En mora'),
(6, '1075248906', 'Mateo Alejandro Castro', 1100000, 100000, 1000000, 5, '2026-10-01', 1100000, 880000, 'En mora'),
(7, '1075248907', 'Juliana Patricia Díaz', 2100000, 300000, 1800000, 6, '2026-08-15', 2016000, 1344000, 'En mora'),
(8, '1075248908', 'Diego Armando Vargas', 900000, 300000, 600000, 3, '2026-07-01', 636000, 0, 'Terminado'),
(9, '1075248909', 'Natalia Fernanda Peña', 1300000, 300000, 1000000, 4, '2026-06-15', 1080000, 0, 'Terminado'),
(10, '1075248910', 'Carlos Eduardo Morales', 1600000, 400000, 1200000, 6, '2026-05-10', 1344000, 0, 'Terminado'),
(11, '1003762767', 'Yulieth Macias', 1800000, 80000, 1720000, 6, '2026-12-26', 1926400, 1926400, 'Al día');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuotas`
--

CREATE TABLE `cuotas` (
  `id` int(10) UNSIGNED NOT NULL,
  `credito_id` int(10) UNSIGNED NOT NULL,
  `numero` int(11) NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `valor` int(11) NOT NULL,
  `valor_pagado` int(11) NOT NULL DEFAULT 0,
  `pendiente` int(11) NOT NULL,
  `estado` enum('Pendiente','Parcial','Pagada','Vencida') NOT NULL DEFAULT 'Pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cuotas`
--

INSERT INTO `cuotas` (`id`, `credito_id`, `numero`, `fecha_vencimiento`, `valor`, `valor_pagado`, `pendiente`, `estado`) VALUES
(1, 1, 1, '2027-01-01', 186666, 0, 186666, 'Pendiente'),
(2, 1, 2, '2027-02-01', 186666, 0, 186666, 'Pendiente'),
(3, 1, 3, '2027-03-01', 186666, 0, 186666, 'Pendiente'),
(4, 1, 4, '2027-04-01', 186666, 0, 186666, 'Pendiente'),
(5, 1, 5, '2027-05-01', 186666, 0, 186666, 'Pendiente'),
(6, 1, 6, '2027-06-01', 186670, 0, 186670, 'Pendiente'),
(7, 2, 1, '2026-12-28', 280000, 280000, 0, 'Pagada'),
(8, 2, 2, '2027-01-28', 280000, 0, 280000, 'Pendiente'),
(9, 2, 3, '2027-02-28', 280000, 0, 280000, 'Pendiente'),
(10, 2, 4, '2027-03-28', 280000, 0, 280000, 'Pendiente'),
(11, 2, 5, '2027-04-28', 280000, 0, 280000, 'Pendiente'),
(12, 2, 6, '2027-05-28', 280000, 0, 280000, 'Pendiente'),
(13, 3, 1, '2027-01-10', 216000, 0, 216000, 'Pendiente'),
(14, 3, 2, '2027-02-10', 216000, 0, 216000, 'Pendiente'),
(15, 3, 3, '2027-03-10', 216000, 0, 216000, 'Pendiente'),
(16, 3, 4, '2027-04-10', 216000, 0, 216000, 'Pendiente'),
(17, 4, 1, '2026-11-28', 373333, 373333, 0, 'Pagada'),
(18, 4, 2, '2026-12-28', 373333, 373333, 0, 'Pagada'),
(19, 4, 3, '2027-01-28', 373333, 0, 373333, 'Pendiente'),
(20, 4, 4, '2027-02-28', 373333, 0, 373333, 'Pendiente'),
(21, 4, 5, '2027-03-28', 373333, 0, 373333, 'Pendiente'),
(22, 4, 6, '2027-04-28', 373335, 0, 373335, 'Pendiente'),
(23, 5, 1, '2026-10-10', 224000, 224000, 0, 'Pagada'),
(24, 5, 2, '2026-11-10', 224000, 224000, 0, 'Pagada'),
(25, 5, 3, '2026-12-10', 224000, 0, 224000, 'Vencida'),
(26, 5, 4, '2027-01-10', 224000, 0, 224000, 'Pendiente'),
(27, 5, 5, '2027-02-10', 224000, 0, 224000, 'Pendiente'),
(28, 5, 6, '2027-03-10', 224000, 0, 224000, 'Pendiente'),
(29, 6, 1, '2026-11-01', 220000, 220000, 0, 'Pagada'),
(30, 6, 2, '2026-12-01', 220000, 0, 220000, 'Vencida'),
(31, 6, 3, '2027-01-01', 220000, 0, 220000, 'Pendiente'),
(32, 6, 4, '2027-02-01', 220000, 0, 220000, 'Pendiente'),
(33, 6, 5, '2027-03-01', 220000, 0, 220000, 'Pendiente'),
(34, 7, 1, '2026-09-15', 336000, 336000, 0, 'Pagada'),
(35, 7, 2, '2026-10-15', 336000, 336000, 0, 'Pagada'),
(36, 7, 3, '2026-11-15', 336000, 0, 336000, 'Vencida'),
(37, 7, 4, '2026-12-15', 336000, 0, 336000, 'Vencida'),
(38, 7, 5, '2027-01-15', 336000, 0, 336000, 'Pendiente'),
(39, 7, 6, '2027-02-15', 336000, 0, 336000, 'Pendiente'),
(40, 8, 1, '2026-08-01', 212000, 212000, 0, 'Pagada'),
(41, 8, 2, '2026-09-01', 212000, 212000, 0, 'Pagada'),
(42, 8, 3, '2026-10-01', 212000, 212000, 0, 'Pagada'),
(43, 9, 1, '2026-07-15', 270000, 270000, 0, 'Pagada'),
(44, 9, 2, '2026-08-15', 270000, 270000, 0, 'Pagada'),
(45, 9, 3, '2026-09-15', 270000, 270000, 0, 'Pagada'),
(46, 9, 4, '2026-10-15', 270000, 270000, 0, 'Pagada'),
(47, 10, 1, '2026-06-10', 224000, 224000, 0, 'Pagada'),
(48, 10, 2, '2026-07-10', 224000, 224000, 0, 'Pagada'),
(49, 10, 3, '2026-08-10', 224000, 224000, 0, 'Pagada'),
(50, 10, 4, '2026-09-10', 224000, 224000, 0, 'Pagada'),
(51, 10, 5, '2026-10-10', 224000, 224000, 0, 'Pagada'),
(52, 10, 6, '2026-11-10', 224000, 224000, 0, 'Pagada'),
(53, 11, 1, '2027-01-26', 321066, 0, 321066, 'Pendiente'),
(54, 11, 2, '2027-02-26', 321066, 0, 321066, 'Pendiente'),
(55, 11, 3, '2027-03-26', 321066, 0, 321066, 'Pendiente'),
(56, 11, 4, '2027-04-26', 321066, 0, 321066, 'Pendiente'),
(57, 11, 5, '2027-05-26', 321066, 0, 321066, 'Pendiente'),
(58, 11, 6, '2027-06-26', 321070, 0, 321070, 'Pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` int(10) UNSIGNED NOT NULL,
  `credito_id` int(10) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `referencia` varchar(80) NOT NULL,
  `monto` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`id`, `credito_id`, `fecha`, `referencia`, `monto`) VALUES
(1, 2, '2026-12-20', 'REF-002-C1', 280000),
(2, 4, '2026-11-27', 'REF-004-C1', 373333),
(3, 4, '2026-12-22', 'REF-004-C2', 373333),
(4, 5, '2026-10-09', 'REF-005-C1', 224000),
(5, 5, '2026-11-09', 'REF-005-C2', 224000),
(6, 6, '2026-10-31', 'REF-006-C1', 220000),
(7, 7, '2026-09-14', 'REF-007-C1', 336000),
(8, 7, '2026-10-14', 'REF-007-C2', 336000),
(9, 8, '2026-09-25', 'REF-008-FULL', 636000),
(10, 9, '2026-10-10', 'REF-009-FULL', 1080000),
(11, 10, '2026-11-05', 'REF-010-FULL', 1344000);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `creditos`
--
ALTER TABLE `creditos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_creditos_cedula` (`cedula`);

--
-- Indices de la tabla `cuotas`
--
ALTER TABLE `cuotas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cuotas_credito` (`credito_id`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pagos_referencia` (`referencia`),
  ADD KEY `idx_pagos_credito` (`credito_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `creditos`
--
ALTER TABLE `creditos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `cuotas`
--
ALTER TABLE `cuotas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cuotas`
--
ALTER TABLE `cuotas`
  ADD CONSTRAINT `fk_cuotas_credito` FOREIGN KEY (`credito_id`) REFERENCES `creditos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `fk_pagos_credito` FOREIGN KEY (`credito_id`) REFERENCES `creditos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
