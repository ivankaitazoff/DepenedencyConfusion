<?php
// Ensure the logs directory exists
$logDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($logDirectory)) {
    mkdir($logDirectory, 0775, true);
}

$requiredParams = ['1', '2', '3'];
$params = [];
foreach ($requiredParams as $param) {
    $params[$param] = isset($_GET[$param]) ? $_GET[$param] : null;
}

$hasAllParams = true;
foreach ($params as $value) {
    if ($value === null) {
        $hasAllParams = false;
        break;
    }
}

$logFile = $logDirectory . DIRECTORY_SEPARATOR . ($hasAllParams ? 'complete.log' : 'missing.log');

$discordWebhookUrl = 'https://discord.com/api/webhooks/1436701382827577476/QkH-1hOM8iPubuY0R7c9JccfSoEOflKryU0IjQxbvkJiGJsAnHAvUEL-v8EuhsgSW7Hu';

if (!function_exists('getallheaders')) {
    function getallheaders()
    {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$headerName] = $value;
            }
        }

        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
        }

        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['Content-Length'] = $_SERVER['CONTENT_LENGTH'];
        }

        return $headers;
    }
}

$headers = getallheaders();

$logEntry = [
    'timestamp' => date('c'),
    'remote_addr' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
    'request_method' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : null,
    'params' => $params,
    'headers' => $headers,
];

file_put_contents($logFile, json_encode($logEntry, JSON_PRETTY_PRINT) . PHP_EOL, FILE_APPEND | LOCK_EX);

if ($hasAllParams && !empty($discordWebhookUrl)) {
    $payload = [
        'content' => sprintf(
            "Request received with params 1=%s, 2=%s, 3=%s",
            $params['1'],
            $params['2'],
            $params['3']
        ),
    ];

    $ch = curl_init($discordWebhookUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    curl_close($ch);
}

header('Content-Type: application/json');
echo json_encode([
    'status' => 'logged',
    'log_file' => basename($logFile),
]);
