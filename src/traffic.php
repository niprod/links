<?php
function trafficDb($dir) {
    if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) {
        throw new RuntimeException('Dossier de données inaccessible');
    }
    $db = new PDO("sqlite:$dir/traffic.sqlite",null,null,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
    $db->exec('PRAGMA busy_timeout=3000');
    $db->exec("CREATE TABLE IF NOT EXISTS events (
        at INTEGER NOT NULL, visitor TEXT NOT NULL, visit TEXT NOT NULL,
        pageview TEXT NOT NULL, source TEXT NOT NULL, device TEXT NOT NULL,
        placement TEXT, title TEXT, destination TEXT
    );
    CREATE INDEX IF NOT EXISTS period ON events(at);
    CREATE INDEX IF NOT EXISTS recent ON events(visitor,at);
    CREATE UNIQUE INDEX IF NOT EXISTS views ON events(pageview) WHERE placement IS NULL");
    return $db;
}

function recordTraffic($dir) {
    if ($_SERVER['REQUEST_METHOD']!=='POST' ||
        ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin' ||
        ($_SERVER['CONTENT_TYPE']??'')!=='application/json') respond(false,403);
    $input = json_decode(file_get_contents('php://input',false,null,0,8193),true);
    foreach (['visitor','view'] as $key) {
        if (!is_string($input[$key]??null) || !preg_match('/^[a-f0-9]{32}$/D',$input[$key])) respond(false,400);
    }
    $source = $input['source']??'';
    if (!is_string($source) || !preg_match('/^[\p{L}0-9_. -]{0,253}$/uD',$source)) respond(false,400);
    $device = ($input['mobile']??false) ? 'Mobile' : 'Ordinateur';
    $placement = $title = $destination = null;
    if (isset($input['group'])) {
        global $profile, $file;
        if (is_file($file)) $profile = json_decode(file_get_contents($file),true);
        $group = $input['group'];
        $index = $input['index']??null;
        if (!in_array($group,['social','links'],true) || !is_int($index)) respond(false,400);
        $item = $profile[$group][$index]??null;
        if (!$item || $item['url']!==($input['url']??null)) respond(false,422);
        $placement = $group==='social'?'Icône':'Bouton';
        $title = $item['title'];
        $destination = $item['url'];
    }

    $now = time();
    $db = trafficDb($dir);
    $db->exec('BEGIN IMMEDIATE');
    $db->prepare('DELETE FROM events WHERE at < ?')->execute([$now-90*86400]);
    $recent = $db->prepare('SELECT visit,source,pageview FROM events
        WHERE visitor=? AND at>? ORDER BY at DESC,rowid DESC LIMIT 1');
    $recent->execute([$input['visitor'],$now-1800]);
    $last = $recent->fetch();
    $visit = bin2hex(random_bytes(16));
    if ($last && ($last['source']===$source || $last['pageview']===$input['view'])) {
        $visit = $last['visit'];
        $source = $last['source'];
    }
    $insert = $db->prepare('INSERT OR IGNORE INTO events
        (at,visitor,visit,pageview,source,device,placement,title,destination) VALUES (?,?,?,?,?,?,?,?,?)');
    $insert->execute([$now,$input['visitor'],$visit,$input['view'],$source,$device,$placement,$title,$destination]);
    $db->exec('COMMIT');
    respond(true);
}

function trafficReport($dir,$days) {
    if (!in_array($days,[1,7,30,90],true)) respond('Période invalide',400);
    $start = (new DateTimeImmutable('today',new DateTimeZone('Europe/Paris')))->modify('-'.($days-1).' days');
    $db = trafficDb($dir);
    $db->beginTransaction();
    $db->prepare('DELETE FROM events WHERE at < ?')->execute([time()-90*86400]);
    $since = $start->getTimestamp();
    $metrics = 'COUNT(DISTINCT visitor) AS visitors, COUNT(DISTINCT visit) AS visits,
        COUNT(*)-COUNT(placement) AS views, COUNT(placement) AS clicks,
        COUNT(DISTINCT CASE WHEN placement IS NOT NULL THEN visit END) AS active';
    $totals = $db->query("SELECT $metrics FROM events WHERE at >= $since")->fetch();
    $sources = $db->query("SELECT source, $metrics FROM events WHERE at >= $since
        GROUP BY source ORDER BY visits DESC, clicks DESC")->fetchAll();
    $targets = $db->query("SELECT source,placement,title,destination,COUNT(*) AS clicks,
        COUNT(DISTINCT visitor) AS visitors FROM events WHERE at >= $since AND placement IS NOT NULL
        GROUP BY source,placement,title,destination ORDER BY clicks DESC,title")->fetchAll();
    $links = $db->query("SELECT placement,title,destination,COUNT(*) AS clicks,
        COUNT(DISTINCT visitor) AS visitors FROM events WHERE at >= $since AND placement IS NOT NULL
        GROUP BY placement,title,destination ORDER BY clicks DESC,title")->fetchAll();
    $devices = $db->query("SELECT device, $metrics FROM events WHERE at >= $since
        GROUP BY device ORDER BY views DESC")->fetchAll();
    $daily = [];
    $query = $db->prepare('SELECT COUNT(*)-COUNT(placement) AS views,COUNT(placement) AS clicks
        FROM events WHERE at>=? AND at<?');
    for ($i=0;$i<$days;$i++) {
        $end = $start->modify('+1 day');
        $query->execute([$start->getTimestamp(),$end->getTimestamp()]);
        $daily[] = ['date'=>$start->format('d/m')] + $query->fetch();
        $start = $end;
    }
    $db->commit();
    return compact('totals','sources','targets','links','devices','daily');
}
