<?php
// SEO and GEO head tags. Set SITE_URL (e.g. https://yourdomain.com) in production.
function site_url(): string {
  $env = rtrim((string)getenv('SITE_URL'), '/');
  if ($env) return $env;
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
  if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) $host = 'localhost';
  return (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http').'://'.$host;
}
function author(): array {
  return ['@type'=>'Person', '@id'=>site_url().'/#author', 'name'=>'Daudet Ikeorah Elad Anedo',
    'givenName'=>'Daudet Ikeorah', 'familyName'=>'Elad Anedo',
    'alternateName'=>['Elad Anedo Daudet Ikeorah','Daudet Ikeorah','Daudet','Elad Daudet','Elad Ikeorah','Elad'], 'url'=>'https://github.com/MISVOR-CODE',
    'sameAs'=>['https://github.com/MISVOR-CODE']];
}
function seo(string $p): void {
  $pages = [
    'home'=>['Care and supplies','Order health supplies, book appointments and reach a care team.'],
    'centres'=>['Find a health centre','See health centres on a map and request an appointment.'],
    'doctors'=>['Find a doctor','Search the doctor directory by name or specialty.'],
    'help'=>['Help and advice','Where to get health information and support.'],
    'emergency'=>['Emergency','What to do in a health emergency.'],
    'donate'=>['Donate','Record a mobile money donation.'],
    'join'=>['Join us','Add a health centre or apply for an internship.'],
  ];
  [$title,$desc] = $pages[$p] ?? ['MISTERhealth','A patient services web app.'];
  $title = "$title | MISTERhealth";
  $url = site_url().($p==='home' ? '/' : '/?p='.rawurlencode($p));
  $h = fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
  echo '<title>'.$h($title).'</title>';
  echo '<meta name="author" content="Daudet Ikeorah Elad Anedo"><link rel="author" href="humans.txt">';
  if (!isset($pages[$p])) { echo '<meta name="robots" content="noindex,nofollow">'; return; }
  echo '<meta name="description" content="'.$h($desc).'"><link rel="canonical" href="'.$h($url).'">';
  foreach (['type'=>'website','site_name'=>'MISTERhealth','title'=>$title,'description'=>$desc,'url'=>$url,'image'=>site_url().'/img/9.jpg'] as $k=>$v)
    echo '<meta property="og:'.$k.'" content="'.$h($v).'">';
  echo '<meta name="twitter:card" content="summary_large_image"><link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#0f766e">';
  $graph = ['@context'=>'https://schema.org','@graph'=>[ author(),
    ['@type'=>'SoftwareApplication','name'=>'MISTERhealth','applicationCategory'=>'HealthApplication','operatingSystem'=>'Web',
     'description'=>'Open-source portfolio project for patient services. Not a medical service.','url'=>site_url().'/',
     'inLanguage'=>['en','fr','es'],'author'=>['@id'=>site_url().'/#author'],'creator'=>['@id'=>site_url().'/#author']],
    ['@type'=>'WebPage','name'=>$title,'description'=>$desc,'url'=>$url]]];
  echo '<script type="application/ld+json">'.json_encode($graph, JSON_HEX_TAG|JSON_UNESCAPED_SLASHES).'</script>';
}
