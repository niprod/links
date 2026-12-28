<?php
$dir = getenv('LINKS_DATA') ?: getenv('HOME').'/.links-page';
$file = "$dir/profile.json";
$hash = "$dir/password";
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond($data, $status=200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
require_once dirname(__DIR__).'/src/profile.php';
$admin = isset($_GET['admin']);
if (!$admin && isset($_GET['event'])) {
    require_once dirname(__DIR__).'/src/traffic.php';
    recordTraffic($dir);
}
if (is_file($file)) $profile = loadProfile($file);
if ($admin) {
    require_once dirname(__DIR__).'/src/traffic.php';
    require dirname(__DIR__).'/src/admin.php';
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $admin?'Administration':htmlspecialchars($profile['title']) ?></title>
<link rel="icon" href="favicon.ico" sizes="16x16 32x32 48x48">
<link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon.png">
<link rel="apple-touch-icon" sizes="180x180" href="assets/icons/apple-touch-icon.png">
<link rel="stylesheet" href="assets/css/style.css">
<?php if ($admin): ?>
<meta name="csrf" content="<?= $_SESSION['csrf'] ?>">
<link rel="stylesheet" href="assets/css/admin.css">
<script defer src="assets/js/admin.js"></script>
<?php endif ?>
</head>
<body>
<?php if ($admin && !$logged): ?>
<form id="login">
<h1>Administration</h1>
<?php if ($origin): ?>
<?php if ($enroll): ?>
<p>Sur ton iPhone, saisis le code affiché dans le Terminal pour associer ta clé d’accès.</p>
<label>Code d’activation<input type="password" required autocomplete="one-time-code" maxlength="32"></label>
<button>Activer ma clé d’accès</button>
<?php else: ?>
<button>Se connecter avec Face ID</button>
<?php endif ?>
<p>Utilise Face ID, Touch ID ou le code de ton appareil.</p>
<script defer src="assets/js/passkey.js"></script>
<?php else: ?>
<label>Mot de passe<input type="password" required autocomplete="current-password"></label>
<button>Se connecter</button>
<?php endif ?>
<p role="alert"></p>
<a href="./">Retour à la page</a>
</form>
<?php else: ?>
<script type="application/json" id="initial"><?= json_encode($profile,JSON_HEX_TAG|JSON_UNESCAPED_SLASHES) ?></script>
<script defer src="assets/js/page.js"></script>
<?php if ($admin): ?>
<header><strong>Mes liens</strong><a href="./" target="_blank" rel="noopener">Voir la page ↗</a><button id="logout">Déconnexion</button></header>
<nav id="tabs" aria-label="Administration">
<button type="button" aria-pressed="true" id="editTab">Ma page</button>
<button type="button" aria-pressed="false" id="statsTab">Statistiques</button>
</nav>
<main id="stats" hidden>
<div class="toolbar"><h1>Statistiques</h1>
<select id="period" aria-label="Période"><option value="1">Aujourd’hui</option><option value="7" selected>7 derniers jours</option><option value="30">30 derniers jours</option><option value="90">90 derniers jours</option></select>
<button type="button" id="refresh" aria-label="Actualiser">Actualiser</button></div>
<div id="report" aria-live="polite"></div>
<section><h2>Identifier une provenance</h2>
<label>Source<input id="origin" maxlength="64" placeholder="Ex. signature-mail" value="signature-mail"></label>
<div class="share"><input readonly aria-label="Lien de suivi" id="tracking"><button type="button" id="copy">Copier</button></div>
<p>Le paramètre utm_source indique d’où vient la visite. À défaut, la page utilise le domaine d’origine si le navigateur le fournit.</p>
</section>
<p>Un visiteur correspond à un navigateur avec un identifiant local aléatoire valable 90 jours. Une visite se termine après 30 minutes d’inactivité. Les événements sont conservés 90 jours. Horaires de Paris.</p>
</main>
<script defer src="assets/js/stats.js"></script>
<div id="workspace">
<form id="editor">
<section><h2>Profil</h2><div id="fields"></div></section>
<section><h2>Icônes sociales</h2><div id="social"></div></section>
<section><h2>Boutons</h2><div id="links"></div></section>
<footer><span role="status"></span><button>Enregistrer</button></footer>
</form>
<aside><div id="page"></div></aside>
</div>
<dialog><button type="button" class="close">Fermer</button><h2>Choisir une icône</h2><input placeholder="Rechercher par nom en anglais" type="search"><div id="choices"></div></dialog>
<?php else: ?>
<main id="page"></main>
<script defer src="assets/js/track.js"></script>
<?php endif ?>
<?php endif ?>
</body></html>
