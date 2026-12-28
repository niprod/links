<?php
$origin = getenv('LINKS_ORIGIN');
if ($origin) {
    require_once __DIR__.'/passkey.php';
    $db = authDb($dir);
    $account = $db->query('SELECT * FROM admin')->fetch();
    $enroll = empty($account['credential']);
    session_name('__Host-links');
}
ini_set('session.use_strict_mode','1');
ini_set('session.gc_maxlifetime','28800');
session_set_cookie_params(['path'=>'/','httponly'=>true,'samesite'=>'Strict','secure'=>$origin || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')]);
session_start();
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(24));
$logged = ($_SESSION['expires']??0)>time() &&
    (!$origin || (!$enroll && ($_SESSION['credential']??null)===$account['credential']));
if ($_GET['admin']==='stats') {
    if (!$logged) respond('Session expirée. Reconnectez-vous.',403);
    respond(trafficReport($dir, (int)($_GET['days']??7)));
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if ($origin && ($_SERVER['HTTP_ORIGIN']??'')!==$origin) respond('Origine incorrecte.',403);
    if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF']??'')) respond('Rechargez la page.',403);
    $body = json_decode(file_get_contents('php://input'),true);
    if ($origin && in_array($_GET['admin'],['options','verify'],true)) {
        passkeyAction($_GET['admin'],$body,$db,$account,$origin);
    }
    if (!$origin && $_GET['admin']==='login') {
        if (!is_file($hash)) respond('Initialisez le mot de passe avec bin/setup.php en ligne de commande.',503);
        if (!password_verify($body['password']??'',trim(file_get_contents($hash)))) {
            usleep(500000);
            respond('Mot de passe incorrect.',403);
        }
        session_regenerate_id(true);
        $_SESSION['expires']=time()+28800;
        respond(true);
    }
    if (!$logged) respond('Session expirée. Reconnectez-vous.',403);
    if ($_GET['admin']==='logout') {
        session_destroy();
        respond(true);
    }
    if ($_GET['admin']!=='save' || !validateProfile($body)) respond('Vérifiez les images, les titres et les adresses des liens.',422);
    $temp = tempnam($dir,'save');
    if (!$temp || !file_put_contents($temp,json_encode($body,JSON_UNESCAPED_SLASHES)) || !rename($temp,$file)) {
        respond('Échec de l’enregistrement sur le serveur.',500);
    }
    respond(true);
}
