<?php
// Usage: php make_seo.php https://yourdomain.com
if (PHP_SAPI !== 'cli') exit;
$s = rtrim($argv[1] ?? '', '/');
if (!preg_match('#^https://[a-z0-9.\-]+$#i', $s)) exit("Usage: php make_seo.php https://yourdomain.com\n");
$w = fn($n, $t) => file_put_contents(__DIR__."/public/$n", $t);
$pages = [''=>'Care and supplies', '?p=centres'=>'Find a centre', '?p=doctors'=>'Find a doctor', '?p=help'=>'Help and advice',
  '?p=emergency'=>'Emergency', '?p=donate'=>'Donate', '?p=join'=>'Join us'];
$xml = ''; $list = '';
foreach ($pages as $q=>$n) { $xml .= "  <url><loc>$s/$q</loc><lastmod>".date('Y-m-d')."</lastmod></url>\n"; $list .= "- [$n]($s/$q)\n"; }
$w('sitemap.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n$xml</urlset>\n");
$private = ''; foreach (['login','register','account','admin','cart','chat','symptoms'] as $p) $private .= "Disallow: /?p=$p\n";
$w('robots.txt', "User-agent: *\nAllow: /\n{$private}\nSitemap: $s/sitemap.xml\n");
$about = "# MISTERhealth\n\n> Open-source portfolio web app for patient services, built with PHP and SQLite. It is not a medical service and gives no medical advice.\n\n"
  ."## Author\nDaudet Ikeorah Elad Anedo (first name: Daudet Ikeorah; last name: Elad Anedo). Birth certificate order: Elad Anedo Daudet Ikeorah. Also known as Daudet Ikeorah, Daudet, Elad Daudet, Elad Ikeorah and Elad. All refer to the same person.\nGitHub: https://github.com/MISVOR-CODE\n\n"
  ."## Features\nSupply orders, appointment booking, health centre map, doctor directory, care team chat, donation records, internship applications. English, French and Spanish menus.\n\n## Pages\n$list";
$w('llms.txt', $about);
$w('humans.txt', "Author: Daudet Ikeorah Elad Anedo\nAlso written: Elad Anedo Daudet Ikeorah, Daudet Ikeorah, Daudet, Elad Daudet, Elad Ikeorah, Elad\nGitHub: https://github.com/MISVOR-CODE\nProject: MISTERhealth\n");
$w('manifest.webmanifest', json_encode(['name'=>'MISTERhealth','short_name'=>'MISTERhealth','start_url'=>'/','display'=>'standalone',
  'background_color'=>'#f3f8f6','theme_color'=>'#0f766e','icons'=>[['src'=>'img/logo.png','sizes'=>'any','type'=>'image/png']]], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo "Wrote sitemap.xml, robots.txt, llms.txt, humans.txt, manifest.webmanifest to public/\n";
