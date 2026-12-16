<?php
/**
 * SPDX-FileCopyrightText: Copyright (c) 2009-2026 Yegor Bugayenko
 * SPDX-License-Identifier: MIT
 */

$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, false) . "\n";
fflush(STDOUT);
while ($client = stream_socket_accept($server, -1)) {
    $request = fgets($client);
    while (($line = fgets($client)) !== false && trim($line) !== '') {
        // Consume the remaining HTTP headers.
    }
    echo explode(' ', $request)[1] . "\n";
    fflush(STDOUT);
    fwrite($client, "HTTP/1.1 200 OK\r\nContent-Length: 2\r\nConnection: close\r\n\r\nOK");
    fclose($client);
}
