<?php

// Test fixture: a one-client HTTP/1.1 server that answers requests with scripted responses.
// Usage: php scripted-http-server.php <responses.json>; prints its address on the first line.
// Each response: {status, headers?, body?, chunked?, close_after?, drop?}. In the body "{conn}" is the
// connection number, "{line}" the request line and "{body}" the request body. "drop" closes the connection
// after reading the request without answering.

declare(strict_types=1);

$responses = json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
fwrite(STDOUT, 'http://' . stream_socket_get_name($server, false) . "\n");
fflush(STDOUT);

$connection = 0;
$next = 0;
while ($next < count($responses) && ($client = @stream_socket_accept($server, 10)) !== false) {
    ++$connection;
    while ($next < count($responses)) {
        $head = '';
        while (($line = fgets($client)) !== false && $line !== "\r\n") {
            $head .= $line;
        }
        if ($line === false) {
            break; // the client closed this connection
        }
        $length = preg_match('/^content-length:\s*(\d+)/mi', $head, $m) === 1 ? (int) $m[1] : 0;
        $body = $length > 0 ? stream_get_contents($client, $length) : '';
        $response = $responses[$next++];
        if (! empty($response['drop'])) {
            break;
        }
        $content = strtr($response['body'] ?? '', ['{conn}' => (string) $connection, '{line}' => strtok($head, "\r\n"), '{body}' => $body]);
        $headers = $response['headers'] ?? [];
        if (! empty($response['chunked'])) {
            $headers['Transfer-Encoding'] = 'chunked';
            $encoded = '';
            foreach (str_split($content, 7) as $piece) {
                $encoded .= dechex(strlen($piece)) . ";ext=1\r\n" . $piece . "\r\n";
            }
            $content = $encoded . "0\r\nX-Trailer: yes\r\n\r\n";
        } elseif (! array_key_exists('Content-Length', $headers)) {
            $headers['Content-Length'] = (string) strlen($content);
        }
        $raw = 'HTTP/1.1 ' . $response['status'] . " X\r\n";
        foreach ($headers as $name => $value) {
            $raw .= $name . ': ' . $value . "\r\n";
        }
        fwrite($client, $raw . "\r\n" . $content);
        if (! empty($response['close_after'])) {
            break;
        }
    }
    fclose($client);
}
