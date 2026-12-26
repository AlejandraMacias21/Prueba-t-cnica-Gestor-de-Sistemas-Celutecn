# Prueba técnica — Gestor de Sistemas (Celutecn)

## Mini Cartera de Créditos — Celutecn Servicios S.A.S.

Aplicación web full-stack para gestionar créditos de equipos (en COP), generar planes de cuotas automáticamente, consultar estados y registrar pagos con idempotencia.

## Estructura 

- `index.html`: Interfaz web (KPIs, tabla de créditos, búsqueda/filtro y modales para crear créditos o ver detalle y pagar).
- `app.js`: Cliente frontend (`apiService`), previsualización del cálculo en vivo, renderizado de cuotas/pagos y manejo de notificaciones.
- `api.php`: API REST en PHP + PDO (`PATH_INFO`) con validaciones, transacciones, recálculo de mora e idempotencia por referencia de pago.
- `<archivo.sql>`: Exportación de la base de datos `celutecn_cartera` (estructura y datos iniciales).

## Requisitos y configuración

- PHP 8+ con extensiones `pdo_mysql` y `json`.
- MySQL / MariaDB con la base de datos `celutecn_cartera` y las tablas `creditos`, `cuotas` y `pagos` (con restricción `UNIQUE` en `pagos.referencia` para garantizar la idempotencia).
- Credenciales actuales en `api.php`: host `127.0.0.1`, base `celutecn_cartera`, usuario `root`, contraseña vacía (ajustar antes de pasar a producción).

## Cómo ejecutar

1. Coloca `index.html`, `app.js`, `api.php` y el archivo `.sql` en el directorio público de tu servidor local (por ejemplo, XAMPP).
2. Inicia MySQL e importa la base de datos `celutecn_cartera` desde el archivo `.sql`.
3. Abre `http://localhost/<carpeta>/index.html` en el navegador.

## Endpoints principales (`api.php`)

- `GET /api.php/creditos?cedula=...`: Lista créditos (opcionalmente filtrados por cédula) y recalcula su estado.
- `GET /api.php/creditos/{id}`: Obtiene el detalle del crédito junto con sus `cuotas` y `pagos`.
- `POST /api.php/creditos`: Crea un crédito, calcula el plan de cuotas y guarda todo en una transacción.
- `POST /api.php/creditos/{id}/pagos`: Aplica un pago en cascada a las cuotas pendientes y actualiza el saldo y estado.

## Reglas implementadas

- **Interés y cuotas:** 2% de interés simple mensual sobre el monto financiado (`valor_equipo - cuota_inicial`), entre 1 y 12 cuotas, ajustando el residuo en la última cuota.
- **Vencimientos:** Calcula fechas mensuales respetando el último día de cada mes.
- **Estados y mora:** Marca cuotas como `Vencida` al pasar su fecha de vencimiento; el crédito pasa a `En mora` si tiene saldo pendiente con más de 3 días de atraso, o a `Terminado` cuando el saldo llega a 0.
- **Idempotencia en pagos:** Bloqueo con `FOR UPDATE` y verificación por `referencia` única para evitar duplicados o aplicar referencias a otro crédito.

