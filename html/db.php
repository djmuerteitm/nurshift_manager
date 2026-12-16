<?php
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function send_json_response(int $statusCode, array $data): void {
    $leaked = ob_get_clean();
    http_response_code($statusCode);
    if (!empty(trim((string)$leaked))) {
        $data['php_output'] = strip_tags((string)$leaked);
    }
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
    $dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dataDir)) {
        if (!@mkdir($dataDir, 0775, true) && !is_dir($dataDir)) {
            send_json_response(500, [
                'ok' => false,
                'error' => 'No se puede crear el directorio data/. Revisa permisos del usuario del servidor web (www-data).',
                'path' => $dataDir
            ]);
        }
    }

    if (!is_writable($dataDir)) {
        send_json_response(500, [
            'ok' => false,
            'error' => 'El directorio data/ no tiene permisos de escritura para el servidor web. Ejecuta: chown -R 33:33 data',
            'path' => $dataDir
        ]);
    }

    $slotFiles = [
        1 => ['id' => 1, 'file' => 'cartelera_1.json', 'defaultName' => 'Cartelera 1', 'defaultColor' => '#eef2ff'],
        2 => ['id' => 2, 'file' => 'cartelera_2.json', 'defaultName' => 'Cartelera 2', 'defaultColor' => '#ecfdf5'],
        3 => ['id' => 3, 'file' => 'cartelera_3.json', 'defaultName' => 'Cartelera 3', 'defaultColor' => '#fff7ed'],
    ];

    $indexPath = $dataDir . DIRECTORY_SEPARATOR . 'carteleras_index.json';

    $readJsonFile = function (string $path): ?array {
        if (!is_file($path)) return null;
        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') return null;
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    };

    $writeJsonFile = function (string $path, array $data): void {
        $tmp = $path . '.tmp.' . getmypid();
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Error codificando JSON para ' . basename($path));
        }
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el archivo temporal en data/. Revisa permisos de escritura.');
        }
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException('No se pudo mover el archivo guardado a ' . basename($path));
        }
    };

    $loadOrInitIndex = function () use ($indexPath, $slotFiles, $dataDir, $readJsonFile, $writeJsonFile): array {
        $existing = $readJsonFile($indexPath);
        $slotsOut = [];
        foreach ($slotFiles as $id => $def) {
            $slotData = $readJsonFile($dataDir . DIRECTORY_SEPARATOR . $def['file']);
            $prevSlotMeta = null;
            if ($existing && isset($existing['slots']) && is_array($existing['slots'])) {
                foreach ($existing['slots'] as $sItem) {
                    if (isset($sItem['id']) && (int)$sItem['id'] === $id) {
                        $prevSlotMeta = $sItem;
                        break;
                    }
                }
            }
            $slotsOut[] = [
                'id' => $id,
                'file' => $def['file'],
                'name' => is_array($slotData) && !empty($slotData['name'])
                    ? (string)$slotData['name']
                    : ($prevSlotMeta['name'] ?? $def['defaultName']),
                'color' => is_array($slotData) && !empty($slotData['color'])
                    ? (string)$slotData['color']
                    : ($prevSlotMeta['color'] ?? $def['defaultColor']),
                'updatedAt' => is_array($slotData) && !empty($slotData['updatedAt'])
                    ? (string)$slotData['updatedAt']
                    : ($prevSlotMeta['updatedAt'] ?? ''),
            ];
        }

        $activeSlot = 1;
        if ($existing && isset($existing['activeSlot'])) {
            $cand = (int)$existing['activeSlot'];
            if (isset($slotFiles[$cand])) $activeSlot = $cand;
        }

        $index = [
            'version' => '3.0RC1',
            'activeSlot' => $activeSlot,
            'slots' => $slotsOut,
        ];
        $writeJsonFile($indexPath, $index);
        return $index;
    };

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'get_index';
        $index = $loadOrInitIndex();

        if ($action === 'get_index') {
            send_json_response(200, ['ok' => true, 'index' => $index]);
        }

        if ($action === 'load_slot') {
            $slot = isset($_GET['slot']) ? (int)$_GET['slot'] : 1;
            if (!isset($slotFiles[$slot])) {
                send_json_response(400, ['ok' => false, 'error' => 'Cartelera no válida (1..3)']);
            }
            $filePath = $dataDir . DIRECTORY_SEPARATOR . $slotFiles[$slot]['file'];
            $payload = $readJsonFile($filePath);
            send_json_response(200, [
                'ok' => true,
                'slot' => $slot,
                'exists' => is_array($payload),
                'payload' => $payload,
                'index' => $index,
            ]);
        }

        send_json_response(400, ['ok' => false, 'error' => 'Acción GET no soportada']);
    }

    if ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody ?: '', true);
        if (!is_array($input)) {
            send_json_response(400, ['ok' => false, 'error' => 'JSON inválido en la petición']);
        }

        $action = $input['action'] ?? 'save_slot';

        if ($action === 'set_active_slot') {
            $activeSlot = isset($input['activeSlot']) ? (int)$input['activeSlot'] : 1;
            if (!isset($slotFiles[$activeSlot])) {
                send_json_response(400, ['ok' => false, 'error' => 'Cartelera no válida']);
            }
            $index = $loadOrInitIndex();
            $index['activeSlot'] = $activeSlot;
            $writeJsonFile($indexPath, $index);
            send_json_response(200, ['ok' => true, 'activeSlot' => $activeSlot, 'index' => $index]);
        }

        if ($action === 'save_slot') {
            $slot = isset($input['slot']) ? (int)$input['slot'] : 1;
            if (!isset($slotFiles[$slot])) {
                send_json_response(400, ['ok' => false, 'error' => 'Cartelera no válida (1..3)']);
            }
            $payload = $input['payload'] ?? null;
            if (!is_array($payload)) {
                send_json_response(400, ['ok' => false, 'error' => 'Payload ausente']);
            }

            $payload['slotId'] = $slot;
            $payload['file'] = $slotFiles[$slot]['file'];
            $payload['updatedAt'] = gmdate('c');

            $filePath = $dataDir . DIRECTORY_SEPARATOR . $slotFiles[$slot]['file'];
            $writeJsonFile($filePath, $payload);

            $index = $loadOrInitIndex();
            $index['activeSlot'] = $slot;
            $writeJsonFile($indexPath, $index);

            send_json_response(200, [
                'ok' => true,
                'slot' => $slot,
                'file' => $slotFiles[$slot]['file'],
                'index' => $index,
            ]);
        }

        send_json_response(400, ['ok' => false, 'error' => 'Acción POST no soportada']);
    }

    send_json_response(405, ['ok' => false, 'error' => 'Método no permitido']);
} catch (Throwable $e) {
    send_json_response(500, [
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
}
