<?php
require __DIR__.'/../src/lib.php';
require __DIR__.'/../src/extra.php';
migrate();
$p = $_GET['p'] ?? 'home'; $u = user();

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!hash_equals($_SESSION['t'] ?? '', post('t')) || empty($_SESSION['t'])) { http_response_code(403); exit('Session expired. Reload the page.'); }
  $a = post('a'); $id = (int)post('id');
  if ($a==='register') {
    $mail = strtolower(post('email'));
    if (!post('name') || !filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen(post('password'))<8) go('register','Enter a name, a valid email and a password of 8+ characters.');
    if (run('SELECT 1 FROM users WHERE email=?',[$mail])->fetch()) go('register','That email is already registered.');
    run('INSERT INTO users(name,email,phone,pass) VALUES(?,?,?,?)',[post('name'),$mail,post('phone'),password_hash(post('password'),PASSWORD_DEFAULT)]);
    session_regenerate_id(true); $_SESSION['uid']=db()->lastInsertId(); go('home','Welcome!');
  }
  if ($a==='login') {
    throttle(strtolower(post('email')));
    $r = run('SELECT * FROM users WHERE email=?',[strtolower(post('email'))])->fetch();
    if (!$r || !password_verify(post('password'),$r['pass'])) go('login','Wrong email or password.');
    session_regenerate_id(true); $_SESSION['uid']=$r['id']; go('home');
  }
  if ($a==='logout') { session_destroy(); header('Location: ?'); exit; }
  if ($a==='add') { $_SESSION['cart'][$id] = min(20, ($_SESSION['cart'][$id] ?? 0)+1); go('home','Added to cart.'); }
  if ($a==='remove') { unset($_SESSION['cart'][$id]); go('cart'); }
  if (!$u) go('login','Please log in first.');
  handle($a,$u,$id);
  if ($a==='order') {
    $total=0; $lines=[];
    foreach ($_SESSION['cart'] ?? [] as $i=>$q) if ($it=run('SELECT * FROM items WHERE id=?',[$i])->fetch()) { $total+=$it['price']*$q; $lines[]="$q x {$it['name']}"; }
    if (!$lines) go('cart','Your cart is empty.');
    $m = in_array(post('method'),['Orange Money','MTN MoMo','Pay at centre']) ? post('method') : 'Pay at centre';
    run('INSERT INTO orders(user_id,total,lines,method) VALUES(?,?,?,?)',[$u['id'],$total,implode(', ',$lines),$m]);
    unset($_SESSION['cart']); go('account','Order placed. No money has been taken yet.');
  }
  if ($a==='book') {
    if (post('day') < date('Y-m-d') || !post('reason') || !run('SELECT 1 FROM centres WHERE approved=1 AND id=?',[$id])->fetch()) go('centres','Choose a centre, a future date and a reason.');
    run('INSERT INTO appointments(user_id,centre_id,day,reason) VALUES(?,?,?,?)',[$u['id'],$id,post('day'),post('reason')]);
    go('account','Appointment requested.');
  }
  if (!$u['admin']) { http_response_code(403); exit('Forbidden'); }
  if ($a==='item') run('INSERT INTO items(name,category,price) VALUES(?,?,?)',[post('name'),post('category'),max(0,(int)post('price'))]);
  if ($a==='price') run('UPDATE items SET price=? WHERE id=?',[max(0,(int)post('price')),$id]);
  if ($a==='centre') run('INSERT INTO centres(name,city,lat,lng) VALUES(?,?,?,?)',[post('name'),post('city'),(float)post('lat'),(float)post('lng')]);
  if ($a==='confirm') run("UPDATE appointments SET status='confirmed' WHERE id=?",[$id]);
  go('admin','Saved.');
}

function btn(string $a, int $id, string $label): string {
  return '<form method="post" class="inline">'.csrf()."<input type=hidden name=a value=$a><input type=hidden name=id value=$id><button>$label</button></form>";
}
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
$base='https://patient.misvor.com';
$seo=[
 'home'=>['MISTERhealth | Health services demo app','MISTERhealth is a demo web app for booking health centre visits and ordering supplies, built by Daudet Ikeorah Elad Anedo (MISVOR).'],
 'doctors'=>['Doctors | MISTERhealth','Browse the doctors listed in the MISTERhealth demo app.'],
 'centres'=>['Find a health centre | MISTERhealth','Find a health centre on the map and request an appointment in the MISTERhealth demo app.'],
 'emergency'=>['Emergency help | MISTERhealth','Emergency help page of the MISTERhealth demo app.'],
 'donate'=>['Donate | MISTERhealth','Donation page of the MISTERhealth demo app.'],
 'join'=>['Join us | MISTERhealth','Join the MISTERhealth demo app.'],
 'help'=>['Help | MISTERhealth','How to use the MISTERhealth demo app.'],
];
$index=is_string($p) && isset($seo[$p]);
[$title,$desc]=$index?$seo[$p]:['MISTERhealth','MISTERhealth demo web app.'];
$url=$base.'/'.($index && $p!=='home'?"?p=$p":'');
$ld=['@context'=>'https://schema.org','@type'=>'WebApplication','name'=>'MISTERhealth','url'=>"$base/",'description'=>$seo['home'][1],'applicationCategory'=>'HealthApplication','creator'=>['@type'=>'Organization','name'=>'MISVOR','founder'=>['@id'=>"$base/#author"]]];
$person=['@context'=>'https://schema.org','@type'=>'Person','@id'=>"$base/#author",'name'=>'Daudet Ikeorah Elad Anedo','givenName'=>'Daudet Ikeorah','familyName'=>'Elad Anedo','alternateName'=>['Elad Anedo Daudet Ikeorah','Daudet Elad','Elad Daudet','Elad Ikeorah','Elad','Daudet'],'jobTitle'=>'Senior AIOps & DevOps Engineer','url'=>"$base/",'worksFor'=>['@type'=>'Organization','name'=>'MISVOR']];
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?></title>
<meta name="description" content="<?=e($desc)?>">
<?php if($index): ?><link rel="canonical" href="<?=e($url)?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="MISTERhealth"><meta property="og:title" content="<?=e($title)?>"><meta property="og:description" content="<?=e($desc)?>"><meta property="og:url" content="<?=e($url)?>"><meta property="og:image" content="<?=$base?>/img/9.jpg"><meta name="twitter:card" content="summary_large_image">
<?php else: ?><meta name="robots" content="noindex">
<?php endif; if($p==='home'): ?><script type="application/ld+json"><?=json_encode($ld,JSON_UNESCAPED_SLASHES|JSON_HEX_TAG)?></script>
<script type="application/ld+json"><?=json_encode($person,JSON_UNESCAPED_SLASHES|JSON_HEX_TAG)?></script>
<?php endif ?>
<meta name="author" content="Daudet Ikeorah Elad Anedo"><link rel="icon" href="img/icon-192.png"><link rel="apple-touch-icon" href="img/icon-192.png"><link rel="manifest" href="site.webmanifest"><link rel="author" href="humans.txt">
<link rel="stylesheet" href="style.css?v=6"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Figtree:wght@400;600&display=swap">
<?php if(getenv('DEMO')): ?><p class="demo">Portfolio demo. Don’t enter real personal or health information. Data resets regularly.</p><?php endif ?>
<header><a class="brand" href="?"><img src="img/logo.png" alt="MISTERhealth"></a>
<input type="checkbox" id="menu" aria-label="Menu"><label for="menu" class="burger">&#9776;</label>
<nav>
<?php $on=fn($k)=>$p===$k?' aria-current="page"':'';
foreach(['home'=>'Services','doctors'=>'Doctors','centres'=>'Find a centre','symptoms'=>'Symptoms','chat'=>'Chat'] as $k=>$l) echo "<a href=\"?p=$k\"{$on($k)}>$l</a>"; ?>
<details><summary>More</summary><div><a href="?p=donate">Donate</a><a href="?p=join">Join us</a><a href="?p=help">Help</a></div></details>
<span class="end"><a class="sos" href="?p=emergency">Emergency</a><a href="?p=cart">Cart (<?=array_sum($_SESSION['cart']??[])?>)</a>
<?php if($u): ?><a href="?p=account">My account</a><?php if($u['admin']) echo '<a href="?p=admin">Admin</a>'; echo btn('logout',0,'Log out'); else: ?><a href="?p=login">Log in</a><a class="cta" href="?p=register">Sign up</a><?php endif ?>
<select id="lang" aria-label="Language"><option value="en">EN</option><option value="fr">FR</option><option value="es">ES</option></select></span>
</nav></header><main>
<?php if($msg) echo '<p class="msg">'.e($msg).'</p>';
if ($p==='login' || $p==='register') { $r=$p==='register'; ?>
<h1><?=$r?'Create your account':'Log in'?></h1><form method="post" class="card"><?=csrf()?><input type="hidden" name="a" value="<?=$p?>">
<?php if($r): ?><label>Full name<input name="name" required></label><label>Phone<input name="phone" type="tel"></label><?php endif ?>
<label>Email<input name="email" type="email" required></label><label>Password<input name="password" type="password" minlength="8" required></label><button><?=$r?'Sign up':'Log in'?></button></form>
<?php if(!$r && getenv('DEMO')) foreach(['patient'=>'Try as patient','admin'=>'Try as admin'] as $who=>$label) echo '<form method="post" class="inline">'.csrf()."<input type=hidden name=a value=login><input type=hidden name=email value=$who@demo.test><input type=hidden name=password value=demo1234><button>$label</button></form> "; ?>
<?php } elseif (page($p,$u)) {} elseif ($p==='symptoms') { $q=is_string($_GET['q']??'')?($_GET['q']??''):''; ?>
<h1>Symptoms guide</h1><p class="warn">General information only, not a diagnosis. Do not take or give any medicine or dose from this page without a clinician. In an emergency<?=EMERGENCY?' call '.e(EMERGENCY):', go to the nearest hospital'?>.</p>
<form><input type="hidden" name="p" value="symptoms"><input name="q" value="<?=e($q)?>" placeholder="Search a condition or symptom"></form>
<?php foreach(run('SELECT * FROM conditions WHERE name LIKE ? OR body LIKE ? LIMIT 100',["%$q%","%$q%"]) as $c) echo '<details><summary>'.e($c['name']).'</summary><div class="pre">'.e($c['body']).'</div></details>';
} elseif ($p==='centres') { $all=run('SELECT * FROM centres WHERE approved=1 ORDER BY name')->fetchAll(); ?>
<h1>Find a centre</h1><?php if(!$all): ?><p>No centres yet. An admin can add them.</p><?php else: ?>
<div id="map"></div><form method="post" class="card"><?=csrf()?><input type="hidden" name="a" value="book"><h2>Book an appointment</h2>
<label>Centre<select name="id"><?php foreach($all as $c) echo "<option value={$c['id']}>".e($c['name'].', '.$c['city']).'</option>'; ?></select></label>
<label>Date<input type="date" name="day" min="<?=date('Y-m-d')?>" required></label><label>Reason<textarea name="reason" required></textarea></label><button>Request appointment</button></form>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css"><script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
<script>const c=<?=json_encode($all, JSON_HEX_TAG)?>,m=L.map('map');L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(m);
c.forEach(x=>{const d=document.createElement('b');d.textContent=x.name;L.marker([x.lat,x.lng]).addTo(m).bindPopup(d)});m.fitBounds(c.map(x=>[x.lat,x.lng]),{maxZoom:13})</script>
<?php endif;
} elseif ($p==='cart') { echo '<h1>Cart</h1>'; $total=0;
  foreach($_SESSION['cart']??[] as $i=>$q) if($it=run('SELECT * FROM items WHERE id=?',[$i])->fetch()) { $total+=$q*$it['price']; echo '<div class="row"><span>'.e("$q x {$it['name']}").'</span><span>'.money($q*$it['price']).'</span>'.btn('remove',$i,'Remove').'</div>'; }
  if(empty($_SESSION['cart'])) echo '<p>Your cart is empty.</p>'; else { ?>
<h2>Total: <?=money($total)?></h2><form method="post" class="card"><?=csrf()?><input type="hidden" name="a" value="order"><label>Payment method<select name="method"><option>Orange Money</option><option>MTN MoMo</option><option>Pay at centre</option></select></label><button>Place order</button></form>
<?php } } elseif ($p==='account' && $u) { echo '<h1>'.e($u['name']).'</h1><h2>Appointments</h2>';
  foreach(run('SELECT a.*,c.name FROM appointments a JOIN centres c ON c.id=a.centre_id WHERE user_id=? ORDER BY day',[$u['id']]) as $r) echo '<div class="row">'.e("{$r['day']} · {$r['name']} · {$r['status']}").'</div>';
  echo '<h2>Orders</h2>';
  foreach(run('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC',[$u['id']]) as $r) echo '<div class="row">'.e("#{$r['id']} · {$r['lines']} · {$r['method']} · {$r['status']}").' · '.money($r['total']).'</div>';
} elseif ($p==='admin' && ($u['admin']??0)) { ?>
<h1>Admin</h1><?php dashboard(); ?><h2>Appointment requests</h2><?php foreach(run("SELECT a.*,u.name,u.phone,c.name centre FROM appointments a JOIN users u ON u.id=user_id JOIN centres c ON c.id=centre_id WHERE status='requested' ORDER BY day") as $r) echo '<div class="row">'.e("{$r['day']} · {$r['name']} {$r['phone']} · {$r['centre']} · {$r['reason']}").btn('confirm',$r['id'],'Confirm').'</div>'; ?>
<?php foreach(['item'=>['name','category','price'],'centre'=>['name','city','lat','lng']] as $a=>$fields) { echo "<form method=post class=card>".csrf()."<input type=hidden name=a value=$a><h2>Add $a</h2>"; foreach($fields as $f) echo "<label>$f<input name=$f required></label>"; echo '<button>Add</button></form>'; }
admin_extra(); echo '<h2>Prices (XAF)</h2>'; foreach(run('SELECT * FROM items') as $it) echo '<form method=post class=row>'.csrf()."<input type=hidden name=a value=price><input type=hidden name=id value={$it['id']}><span>".e($it['name'])."</span><input type=number min=0 name=price value={$it['price']}><button>Save</button></form>";
} else { ?>
<section class="hero"><div><h1>Health care, closer to home</h1>
<p>Book a visit, order supplies and talk to a care team in one place.</p>
<p><a class="cta" href="?p=centres">Book an appointment</a> <a class="ghost" href="?p=chat">Chat with us</a></p><form class="find"><input type="hidden" name="p" value="symptoms"><input name="q" aria-label="Search symptoms" placeholder="What are you feeling?"><button>Search</button></form></div>
<img src="img/9.jpg" alt="Patient consultation"></section>
<?php stats(); carousel(); echo '<span id="catalog"></span>'; $cat=null;
foreach(run('SELECT * FROM items ORDER BY category,id') as $it) {
  if($cat!==$it['category']) { if($cat!==null) echo '</div>'; $cat=$it['category']; echo '<h2>'.e($cat).'</h2><div class="grid">'; }
  echo '<article>'.(file_exists(__DIR__."/img/{$it['id']}.jpg")?"<img src=img/{$it['id']}.jpg alt='' loading=lazy>":'<div class=blank></div>').'<h3>'.e($it['name']).'</h3><div class="buy"><b>'.money($it['price']).'</b>'.btn('add',$it['id'],'Add to cart').'</div></article>';
}
if($cat!==null) echo '</div>'; ?>
<section><h2>About MISTERhealth</h2><p>MISTERhealth is a demo web app where you can find a health centre, request an appointment and order supplies. It was built as a portfolio project by Daudet Ikeorah Elad Anedo of MISVOR. On official documents the name appears as Elad Anedo Daudet Ikeorah, with the family name first. Elad, Daudet, Elad Daudet and Elad Ikeorah refer to the same person. It is not a real healthcare provider.</p></section>
<?php } ?>
</main><div class="tabs"><a href="?">Services</a><a href="?p=centres">Find a centre</a><a href="?p=chat">Chat</a><a href="?p=emergency">Emergency</a></div><footer><b>MISTERhealth</b><p>Not a substitute for professional care. <a href="?p=emergency">Emergency help</a></p><small>© <?=date('Y')?> MISTERhealth · Built by MISVOR (Daudet Ikeorah Elad Anedo)</small></footer><script src="i18n.js"></script><script src="app.js?v=5"></script>
