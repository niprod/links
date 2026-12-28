<?php
if (PHP_SAPI !== 'cli') exit;
$dir = getenv('LINKS_DATA') ?: getenv('HOME').'/.links-page';
umask(0077);
if (!is_dir($dir) && !mkdir($dir,0700,true)) exit(1);
if (getenv('LINKS_ORIGIN')) {
    require_once dirname(__DIR__).'/src/passkey.php';
    $db = authDb($dir);
    $db->exec('BEGIN IMMEDIATE');
    $registered = $db->query('SELECT credential FROM admin')->fetchColumn();
    if ($registered && ($argv[1]??'')!=='reset') {
        echo "Clé d’accès déjà enregistrée.\n";
        exit;
    }
    $code = bin2hex(random_bytes(16));
    $db->prepare('UPDATE admin SET credential=NULL,public_key=NULL,handle=NULL,activation=?,deadline=?')
        ->execute([hash('sha256',$code),time()+600]);
    $db->exec('COMMIT');
    echo "Administration : ",getenv('LINKS_ORIGIN'),"/?admin\n";
    echo "Code d’activation à usage unique, valable 10 minutes : ",$code,PHP_EOL;
    exit;
}
if (file_exists("$dir/password")) exit("Mot de passe déjà défini.\n");
$password = bin2hex(random_bytes(12));
if (!file_put_contents("$dir/password",password_hash($password,PASSWORD_DEFAULT))) exit(1);
echo $password, PHP_EOL;
