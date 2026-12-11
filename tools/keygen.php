<?php
// Generează perechea de chei pentru semnarea pachetelor. Cheia privată NU intră în repository și nici în pachete.
// Utilizare: php tools/keygen.php [director-chei]   (implicit: release-keys/, ignorat de git)
$root = dirname(__DIR__);
$dir = $argv[1] ?? $root . '/release-keys';
$private = $dir . '/benuti-release-private.pem';
if (is_file($private)) {
    fwrite(STDERR, "Există deja o cheie privată la $private. Nu o suprascriu.\n");
    exit(1);
}
@mkdir($dir, 0700, true);
$key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 3072]);
openssl_pkey_export($key, $pem);
file_put_contents($private, $pem);
chmod($private, 0600);
file_put_contents($root . '/app/update-public-key.pem', openssl_pkey_get_details($key)['key']);
echo "Cheie privată: $private (păstrați-o în afara serverului și a repository-ului)\nCheie publică: app/update-public-key.pem\n";
