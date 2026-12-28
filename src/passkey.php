<?php
use lbuchs\WebAuthn\WebAuthn;

function authDb($dir) {
    $db = new PDO("sqlite:$dir/admin.sqlite",null,null,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
    $db->exec('PRAGMA busy_timeout=3000');
    $db->exec('CREATE TABLE IF NOT EXISTS admin (
        id INTEGER PRIMARY KEY CHECK(id=1), activation TEXT, deadline INTEGER,
        credential TEXT, public_key TEXT, handle TEXT
    )');
    $db->exec('INSERT OR IGNORE INTO admin(id) VALUES(1)');
    return $db;
}

function decodeField($data,$key) {
    $value = $data[$key]??'';
    if (!is_string($value) || !$value || strlen($value)>65536) throw new InvalidArgumentException();
    $bytes = base64_decode($value,true);
    if ($bytes===false) throw new InvalidArgumentException();
    return $bytes;
}

function passkeyAction($action,$body,$db,$account,$origin) {
    require_once dirname(__DIR__).'/vendor/autoload.php';
    $web = new WebAuthn('Mes liens',parse_url($origin,PHP_URL_HOST),['none'],true);
    $create = empty($account['credential']);
    if ($action==='options') {
        if ($create) {
            $code = $body['code']??'';
            if (!is_string($code) || $account['deadline']<time() ||
                !hash_equals($account['activation'],hash('sha256',trim($code)))) {
                respond('Code incorrect ou expiré. Relancez l’activation depuis la VM.',403);
            }
            $handle = random_bytes(32);
            $options = $web->getCreateArgs($handle,'Admin','Administration de Mes liens',90,true,true,false);
        } else {
            $options = $web->getGetArgs([base64_decode($account['credential'])],90,true,true,true,true,true,true);
        }
        $_SESSION['pending'] = [
            'challenge'=>$web->getChallenge()->getBinaryString(),
            'until'=>time()+120,
            'binding'=>$create ? $account['activation'] : $account['credential'],
            'handle'=>$create ? base64_encode($handle) : $account['handle'],
            'create'=>$create
        ];
        respond($options->publicKey);
    }

    $pending = $_SESSION['pending']??null;
    unset($_SESSION['pending']);
    if (!$pending || $pending['until']<time() || $pending['create']!==$create ||
        $pending['binding']!==($create ? $account['activation'] : $account['credential'])) {
        respond('Demande expirée. Réessayez.',403);
    }
    try {
        $client = decodeField($body,'clientDataJSON');
        $info = json_decode($client,true);
        if (($info['origin']??'')!==$origin || ($info['crossOrigin']??false)) throw new InvalidArgumentException();
        $id = base64_encode(decodeField($body,'id'));
        if ($create) {
            $key = $web->processCreate($client,decodeField($body,'attestationObject'),$pending['challenge'],true,true);
            if ($id!==base64_encode($key->credentialId)) throw new InvalidArgumentException();
            $save = $db->prepare('UPDATE admin SET credential=?,public_key=?,handle=?,activation=NULL,deadline=NULL
                WHERE id=1 AND credential IS NULL AND activation=? AND deadline>=?');
            $save->execute([$id,$key->credentialPublicKey,$pending['handle'],$pending['binding'],time()]);
            if ($save->rowCount()!==1) respond('Code expiré ou déjà utilisé.',403);
        } else {
            if ($account['credential']!==$id || (!empty($body['userHandle']) && $account['handle']!==$body['userHandle'])) {
                throw new InvalidArgumentException();
            }
            $web->processGet($client,decodeField($body,'authenticatorData'),decodeField($body,'signature'),
                $account['public_key'],$pending['challenge'],null,true,true);
        }
    } catch (Throwable $e) {
        respond('Impossible de valider la clé d’accès. Réessayez.',403);
    }
    session_regenerate_id(true);
    $_SESSION = ['credential'=>$id,'expires'=>time()+28800];
    respond(true);
}
