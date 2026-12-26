<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

$host = '127.0.0.1';
$db   = 'celutecn_cartera';
$user = 'root';
$pass = '';

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

function jsonResponse($data, int $status = 200): void {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

function esFechaISO(string $fecha): bool {
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) return false;
  [$y, $m, $d] = array_map('intval', explode('-', $fecha));
  return checkdate($m, $d, $y);
}

function calcularVencimiento(string $fechaInicio, int $meses): string {
  [$y, $m, $d] = array_map('intval', explode('-', $fechaInicio));
  $totalMeses = ($m - 1) + $meses;
  $anio = $y + intdiv($totalMeses, 12);
  $mes  = ($totalMeses % 12) + 1;
  $ultimoDia = (int)date('t', mktime(0, 0, 0, $mes, 1, $anio));
  $dia = min($d, $ultimoDia);
  return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
}

function recalcularEstadoCredito(PDO $pdo, int $creditoId, int $saldoPendiente): string {
  $hoy = (new DateTimeImmutable('today'))->format('Y-m-d');
  $limiteMora = (new DateTimeImmutable('today'))->modify('-3 days')->format('Y-m-d');

  // Marca cuotas con saldo vencido como 'Vencida' cuando aún estaban en 'Pendiente'
  $pdo->prepare(
    'UPDATE cuotas
     SET estado = "Vencida"
     WHERE credito_id = ? AND pendiente > 0 AND fecha_vencimiento < ? AND estado = "Pendiente"'
  )->execute([$creditoId, $hoy]);

  if ($saldoPendiente <= 0) {
    return 'Terminado';
  }

  $stmt = $pdo->prepare(
    'SELECT COUNT(*) FROM cuotas WHERE credito_id = ? AND pendiente > 0 AND fecha_vencimiento < ?'
  );
  $stmt->execute([$creditoId, $limiteMora]);
  return ((int)$stmt->fetchColumn() > 0) ? 'En mora' : 'Al día';
}

$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$segments = array_values(array_filter(explode('/', $pathInfo)));
$method   = $_SERVER['REQUEST_METHOD'];

if (($segments[0] ?? '') !== 'creditos') {
  jsonResponse(['message' => 'Ruta no encontrada'], 404);
}

// GET /api.php/creditos?cedula=...
if ($method === 'GET' && count($segments) === 1) {
  $cedula = trim($_GET['cedula'] ?? '');
  if ($cedula !== '') {
    $stmt = $pdo->prepare('SELECT * FROM creditos WHERE cedula LIKE ? ORDER BY id DESC');
    $stmt->execute(["%$cedula%"]);
  } else {
    $stmt = $pdo->query('SELECT * FROM creditos ORDER BY id DESC');
  }
  $creditos = $stmt->fetchAll();

  $upd = $pdo->prepare('UPDATE creditos SET estado = ? WHERE id = ? AND estado <> ?');
  foreach ($creditos as &$c) {
    $estadoCalculado = recalcularEstadoCredito($pdo, (int)$c['id'], (int)$c['saldo_pendiente']);
    if ($estadoCalculado !== $c['estado']) {
      $upd->execute([$estadoCalculado, (int)$c['id'], $estadoCalculado]);
      $c['estado'] = $estadoCalculado;
    }
  }
  unset($c);

  jsonResponse($creditos);
}

// GET /api.php/creditos/{id}
if ($method === 'GET' && count($segments) === 2) {
  $id = (int)$segments[1];
  $stmt = $pdo->prepare('SELECT * FROM creditos WHERE id = ?');
  $stmt->execute([$id]);
  $credito = $stmt->fetch();
  if (!$credito) jsonResponse(['message' => 'Crédito no encontrado'], 404);

  $credito['estado'] = recalcularEstadoCredito($pdo, $id, (int)$credito['saldo_pendiente']);

  $qStmt = $pdo->prepare('SELECT * FROM cuotas WHERE credito_id = ? ORDER BY numero ASC');
  $qStmt->execute([$id]);
  $credito['cuotas'] = $qStmt->fetchAll();

  $pStmt = $pdo->prepare('SELECT * FROM pagos WHERE credito_id = ? ORDER BY id DESC');
  $pStmt->execute([$id]);
  $credito['pagos'] = $pStmt->fetchAll();

  jsonResponse($credito);
}

// POST /api.php/creditos
if ($method === 'POST' && count($segments) === 1) {
  $input = json_decode(file_get_contents('php://input'), true) ?? [];
  $cedula = trim($input['cedula'] ?? '');
  $nombre = trim($input['nombre_cliente'] ?? '');
  $equipo = (int)($input['valor_equipo'] ?? 0);
  $inicial = (int)($input['cuota_inicial'] ?? 0);
  $cuotasNum = (int)($input['numero_cuotas'] ?? 0);
  $fechaInicio = trim($input['fecha_inicio'] ?? '');

  if (!preg_match('/^\d{6,10}$/', $cedula)) jsonResponse(['message' => 'Cédula inválida (6 a 10 dígitos)'], 422);
  if ($nombre === '') jsonResponse(['message' => 'Nombre obligatorio'], 422);
  if ($equipo <= 0 || $inicial < 0 || $inicial >= $equipo) jsonResponse(['message' => 'Valores inválidos'], 422);
  if ($cuotasNum < 1 || $cuotasNum > 12) jsonResponse(['message' => 'Cuotas entre 1 y 12'], 422);
  if (!esFechaISO($fechaInicio)) jsonResponse(['message' => 'Fecha de inicio inválida'], 422);

  $financiado = $equipo - $inicial;
  $interes = intdiv($financiado * 2 * $cuotasNum + 50, 100);
  $totalPagar = $financiado + $interes;
  $cuotaBase  = intdiv($totalPagar, $cuotasNum);
  $residuo    = $totalPagar - ($cuotaBase * $cuotasNum);

  $pdo->beginTransaction();
  try {
    $stmt = $pdo->prepare(
      'INSERT INTO creditos (cedula, nombre_cliente, valor_equipo, cuota_inicial, monto_financiado, numero_cuotas, fecha_inicio, total_a_pagar, saldo_pendiente, estado)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "Al día")'
    );
    $stmt->execute([$cedula, $nombre, $equipo, $inicial, $financiado, $cuotasNum, $fechaInicio, $totalPagar, $totalPagar]);
    $creditoId = (int)$pdo->lastInsertId();

    $qInsert = $pdo->prepare(
      'INSERT INTO cuotas (credito_id, numero, fecha_vencimiento, valor, valor_pagado, pendiente, estado)
       VALUES (?, ?, ?, ?, 0, ?, "Pendiente")'
    );
    for ($i = 1; $i <= $cuotasNum; $i++) {
      $valor = ($i === $cuotasNum) ? ($cuotaBase + $residuo) : $cuotaBase;
      $vence = calcularVencimiento($fechaInicio, $i);
      $qInsert->execute([$creditoId, $i, $vence, $valor, $valor]);
    }

    $estadoInicial = recalcularEstadoCredito($pdo, $creditoId, $totalPagar);
    if ($estadoInicial !== 'Al día') {
      $pdo->prepare('UPDATE creditos SET estado = ? WHERE id = ?')->execute([$estadoInicial, $creditoId]);
    }

    $pdo->commit();
    jsonResponse(['id' => $creditoId, 'total_a_pagar' => $totalPagar, 'estado' => $estadoInicial], 201);
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }
    jsonResponse(['message' => 'Error al crear crédito: ' . $e->getMessage()], 500);
  }
}

// POST /api.php/creditos/{id}/pagos
if ($method === 'POST' && count($segments) === 3 && $segments[2] === 'pagos') {
  $id = (int)$segments[1];
  $input = json_decode(file_get_contents('php://input'), true) ?? [];
  $monto = (int)($input['monto'] ?? 0);
  $fecha = trim($input['fecha'] ?? '');
  $ref   = trim($input['referencia'] ?? '');

  if ($monto <= 0 || $ref === '') jsonResponse(['message' => 'Monto y referencia obligatorios'], 422);
  if (!esFechaISO($fecha)) jsonResponse(['message' => 'Fecha de pago inválida'], 422);

  $hoy = (new DateTimeImmutable('today'))->format('Y-m-d');
  if ($fecha > $hoy) jsonResponse(['message' => 'La fecha del pago no puede ser futura'], 422);

  $pdo->beginTransaction();
  try {
    $stmt = $pdo->prepare('SELECT * FROM creditos WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $credito = $stmt->fetch();
    if (!$credito) {
      $pdo->rollBack();
      jsonResponse(['message' => 'Crédito no encontrado'], 404);
    }

    $responderIdempotente = function (array $pagoExistente, int $saldoActual, string $estadoActual) use ($pdo) {
      $pdo->commit();
      jsonResponse([
        'ok' => true,
        'idempotent' => true,
        'pago_id' => (int)$pagoExistente['id'],
        'saldo_pendiente' => $saldoActual,
        'estado' => $estadoActual,
        'aplicado_a_cuotas' => [],
      ]);
    };

    // R7: idempotencia por referencia única
    $dupStmt = $pdo->prepare('SELECT * FROM pagos WHERE referencia = ? LIMIT 1');
    $dupStmt->execute([$ref]);
    $pagoExistente = $dupStmt->fetch();
    if ($pagoExistente) {
      if ((int)$pagoExistente['credito_id'] !== $id) {
        $pdo->rollBack();
        jsonResponse(['message' => 'La referencia ya pertenece a otro crédito'], 409);
      }
      $responderIdempotente($pagoExistente, (int)$credito['saldo_pendiente'], (string)$credito['estado']);
    }

    if ((int)$credito['saldo_pendiente'] <= 0) {
      $pdo->rollBack();
      jsonResponse(['message' => 'El crédito ya está terminado y no admite más pagos'], 422);
    }

    if ($monto > (int)$credito['saldo_pendiente']) {
      $pdo->rollBack();
      jsonResponse(['message' => 'El monto supera el saldo pendiente'], 422);
    }

    try {
      $pInsert = $pdo->prepare('INSERT INTO pagos (credito_id, fecha, referencia, monto) VALUES (?, ?, ?, ?)');
      $pInsert->execute([$id, $fecha, $ref, $monto]);
      $pagoId = (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
      $sqlState = $e->getCode();
      $driverCode = $e->errorInfo[1] ?? null;
      if ($sqlState === '23000' || $driverCode === 1062) {
        $dupStmt->execute([$ref]);
        $pagoExistente = $dupStmt->fetch();
        if ($pagoExistente) {
          if ((int)$pagoExistente['credito_id'] !== $id) {
            $pdo->rollBack();
            jsonResponse(['message' => 'La referencia ya pertenece a otro crédito'], 409);
          }
          $responderIdempotente($pagoExistente, (int)$credito['saldo_pendiente'], (string)$credito['estado']);
        }
      }
      throw $e;
    }

    $restante = $monto;
    $cuotasStmt = $pdo->prepare('SELECT * FROM cuotas WHERE credito_id = ? AND pendiente > 0 ORDER BY numero ASC FOR UPDATE');
    $cuotasStmt->execute([$id]);
    $cuotas = $cuotasStmt->fetchAll();

    $qUpdate = $pdo->prepare('UPDATE cuotas SET valor_pagado = ?, pendiente = ?, estado = ? WHERE id = ?');
    $aplicado = [];
    foreach ($cuotas as $q) {
      if ($restante <= 0) break;
      $abono = min($restante, (int)$q['pendiente']);
      $nuevoPagado = (int)$q['valor_pagado'] + $abono;
      $nuevoPendiente = (int)$q['valor'] - $nuevoPagado;
      $estado = $nuevoPendiente === 0 ? 'Pagada' : 'Parcial';
      $qUpdate->execute([$nuevoPagado, $nuevoPendiente, $estado, $q['id']]);
      $aplicado[] = [
        'cuota_id' => (int)$q['id'],
        'numero' => (int)$q['numero'],
        'aplicado' => $abono,
        'pendiente_cuota' => $nuevoPendiente,
        'estado_cuota' => $estado,
      ];
      $restante -= $abono;
    }

    $nuevoSaldo = max(0, (int)$credito['saldo_pendiente'] - $monto);
    $estadoCredito = recalcularEstadoCredito($pdo, $id, $nuevoSaldo);
    $cUpdate = $pdo->prepare('UPDATE creditos SET saldo_pendiente = ?, estado = ? WHERE id = ?');
    $cUpdate->execute([$nuevoSaldo, $estadoCredito, $id]);

    $pdo->commit();
    jsonResponse([
      'ok' => true,
      'idempotent' => false,
      'pago_id' => $pagoId,
      'saldo_pendiente' => $nuevoSaldo,
      'estado' => $estadoCredito,
      'aplicado_a_cuotas' => $aplicado,
    ]);
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }
    jsonResponse(['message' => 'Error al registrar el pago'], 500);
  }
}

jsonResponse(['message' => 'Método no permitido'], 405);