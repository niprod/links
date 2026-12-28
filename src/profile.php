<?php
const PROFILE_IMAGES = [
    'cover' => 'assets/images/alpes.jpg',
    'portrait' => 'assets/images/portrait.jpg'
];

$profile = [
    'title' => 'Lucas Morel', 'subtitle' => 'Photographe & vidéaste',
    'description' => 'Basé à Annecy, entre lacs et montagnes.',
    'portrait' => PROFILE_IMAGES['portrait'], 'cover' => PROFILE_IMAGES['cover'], 'background' => '#0c111d',
    'social' => [
        ['icon'=>'instagram-logo','title'=>'Instagram','url'=>'https://www.instagram.com/'],
        ['icon'=>'youtube-logo','title'=>'YouTube','url'=>'https://www.youtube.com/'],
        ['icon'=>'x-logo','title'=>'X','url'=>'https://x.com/'],
        ['icon'=>'linkedin-logo','title'=>'LinkedIn','url'=>'https://www.linkedin.com/'],
        ['icon'=>'envelope','title'=>'E-mail','url'=>'mailto:lucas@example.com']
    ],
    'links' => [
        ['icon'=>'camera','title'=>'Mon portfolio','subtitle'=>'Découvrir mes projets photo et vidéo','url'=>'https://unsplash.com/','color'=>'#ffab82'],
        ['icon'=>'youtube-logo','title'=>'Ma chaîne YouTube','subtitle'=>'Vlogs, aventures et coulisses','url'=>'https://www.youtube.com/','color'=>''],
        ['icon'=>'image','title'=>'Tirages photo','subtitle'=>'Paysages en édition limitée','url'=>'https://www.etsy.com/','color'=>''],
        ['icon'=>'paper-plane','title'=>'Ma newsletter','subtitle'=>'Le carnet de route mensuel','url'=>'https://substack.com/','color'=>''],
        ['icon'=>'envelope','title'=>'Me contacter','subtitle'=>'Projets et collaborations','url'=>'mailto:lucas@example.com','color'=>'']
    ]
];

function loadProfile($file) {
    $saved = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    // Les anciens profils stockaient le nom des photos par défaut sans répertoire.
    foreach (PROFILE_IMAGES as $key=>$path) {
        if (($saved[$key]??null)===basename($path)) $saved[$key]=$path;
    }
    return $saved;
}

function colorOk($color) {
    return is_string($color) && preg_match('/^#[a-f0-9]{6}$/iD',$color);
}
function validateProfile($p) {
    foreach (['title','subtitle','description'] as $name) {
        if (!is_string($p[$name]??null) || strlen($p[$name])>3000) return false;
    }
    if (!trim($p['title']) || !colorOk($p['background']??null)) return false;
    foreach (PROFILE_IMAGES as $key=>$default) {
        $value = $p[$key]??null;
        if ($value === $default) continue;
        if (!is_string($value) || strlen($value)>5000000 || strpos($value,'data:image/jpeg;base64,')!==0) return false;
        $info = @getimagesizefromstring(base64_decode(substr($value,23),true) ?: ' ');
        if (!$info || $info[2]!==IMAGETYPE_JPEG || max($info[0],$info[1])>3000) return false;
    }
    $icons = json_decode(file_get_contents(dirname(__DIR__).'/public/assets/icons/phosphor.json'),true);
    foreach (['social','links'] as $group) {
        if (!is_array($p[$group]??null) || $p[$group]!==array_values($p[$group])) return false;
        foreach ($p[$group] as $entry) {
            if (!is_array($entry) || !isset($icons[$entry['icon']??''])) return false;
            if (!is_string($entry['title']??null) || !trim($entry['title'])) return false;
            $url = $entry['url']??'';
            if (!is_string($url) || !preg_match('~^(https?://[^/\s]+|mailto:[^\s@]+@[^\s@]+|tel:\+?[0-9])[^\s]*$~iD',$url)) return false;
            if ($group==='links' && (!is_string($entry['subtitle']??null) ||
                ($entry['color']!=='' && !colorOk($entry['color'])))) return false;
        }
    }
    return true;
}
