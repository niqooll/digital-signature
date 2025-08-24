<?php
// Simple key generation
if (!file_exists('keys')) {
    mkdir('keys', 0755, true);
}

// Generate with explicit error checking
$config = array(
    "digest_alg" => "sha256",
    "private_key_bits" => 2048,
    "private_key_type" => OPENSSL_KEYTYPE_RSA,
);

echo "Generating keys...\n";
$res = openssl_pkey_new($config);

if (!$res) {
    die("Error: " . openssl_error_string());
}

openssl_pkey_export($res, $privateKey);
$publicKey = openssl_pkey_get_details($res);
$publicKey = $publicKey["key"];

file_put_contents('keys/private.pem', $privateKey);
file_put_contents('keys/public.pem', $publicKey);

echo "Keys generated successfully!";
?>