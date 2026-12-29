<?php
/**
 * Test M365 SMTP. Run: php bin/test_smtp.php
 * Prints Microsoft's 535 reason (AUTH disabled vs bad password). Does not print the password.
 */
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/config/bootstrap.php';

use Cake\Mailer\TransportFactory;

$cfg = TransportFactory::getConfig('durotech');
$host = (string)($cfg['host'] ?? 'smtp.office365.com');
$port = (int)($cfg['port'] ?? 587);
$user = (string)($cfg['username'] ?? '');
$pass = (string)($cfg['password'] ?? '');
fwrite(STDOUT, "host={$host} port={$port} user={$user} password_length=" . strlen($pass) . "\n");

$errno = 0;
$errstr = '';
$fp = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 20);
if (!$fp) {
    fwrite(STDERR, "Connect failed: {$errstr} ({$errno})\n");
    exit(1);
}
$read = function () use ($fp) {
    $out = '';
    while (($line = fgets($fp, 515)) !== false) {
        $out .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $out;
};
$cmd = function ($line) use ($fp, $read) {
    fwrite($fp, $line . "\r\n");
    return $read();
};

echo 'banner: ' . $read();
echo 'EHLO: ' . $cmd('EHLO cake3app.local');
echo 'STARTTLS: ' . $cmd('STARTTLS');
$crypto = stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
if (!$crypto) {
    fwrite(STDERR, "TLS handshake failed\n");
    exit(1);
}
echo "TLS: ok\n";
echo 'EHLO2: ' . $cmd('EHLO cake3app.local');
echo 'AUTH LOGIN: ' . $cmd('AUTH LOGIN');
echo 'USER: ' . $cmd(base64_encode($user));
$passReply = $cmd(base64_encode($pass));
echo 'PASS: ' . $passReply;
$cmd('QUIT');
fclose($fp);

if (strpos($passReply, '235') === 0) {
    fwrite(STDOUT, "AUTH OK — Outlook accepted this mailbox.\n");
    exit(0);
}

fwrite(STDOUT, "\nWhat this means:\n");
if (stripos($passReply, '5.7.139') !== false || stripos($passReply, 'SmtpClientAuthentication') !== false) {
    fwrite(STDOUT, "Authenticated SMTP is OFF for the tenant or this mailbox. Turn it on, wait 15 minutes.\n");
} elseif (stripos($passReply, '5.7.57') !== false) {
    fwrite(STDOUT, "Client not authenticated — SMTP AUTH still blocked.\n");
} elseif (stripos($passReply, '535') !== false) {
    fwrite(STDOUT, "Wrong password, or MFA needs a NEW app password (not the Outlook login password).\n");
} else {
    fwrite(STDOUT, "Microsoft rejected AUTH. Use the PASS line above.\n");
}
exit(1);
