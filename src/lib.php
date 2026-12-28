<?php
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
const EMERGENCY = ''; // set your local emergency number

function db(): PDO {
  static $db;
  if ($db) return $db;
  $db = new PDO('sqlite:'.__DIR__.'/../data/app.db', null, null,
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  if (!$db->query("SELECT 1 FROM sqlite_master WHERE name='users'")->fetch()) seed($db);
  return $db;
}
function run(string $sql, array $a=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($a); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { return trim(is_string($_POST[$k]??null) ? $_POST[$k] : ''); }
function money(int $v): string { return $v ? number_format($v).' XAF' : 'Free'; }
function user(): ?array { return isset($_SESSION['uid']) ? (run('SELECT * FROM users WHERE id=?',[$_SESSION['uid']])->fetch() ?: null) : null; }
function go(string $p, string $msg=''): never { $_SESSION['msg']=$msg; header("Location: ?p=$p"); exit; }
function csrf(): string { $_SESSION['t'] ??= bin2hex(random_bytes(16)); return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">'; }

function seed(PDO $db): void {
  $db->beginTransaction();
  $db->exec("
  CREATE TABLE users(id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, phone TEXT, pass TEXT, admin INT DEFAULT 0);
  CREATE TABLE items(id INTEGER PRIMARY KEY, name TEXT, category TEXT, price INT);
  CREATE TABLE centres(id INTEGER PRIMARY KEY, name TEXT, city TEXT, lat REAL, lng REAL);
  CREATE TABLE appointments(id INTEGER PRIMARY KEY, user_id INT, centre_id INT, day TEXT, reason TEXT, status TEXT DEFAULT 'requested');
  CREATE TABLE orders(id INTEGER PRIMARY KEY, user_id INT, total INT, lines TEXT, method TEXT, status TEXT DEFAULT 'awaiting payment', created TEXT DEFAULT CURRENT_TIMESTAMP);
  CREATE TABLE conditions(id INTEGER PRIMARY KEY, name TEXT, body TEXT);");
  $i = $db->prepare('INSERT INTO items(name,category,price) VALUES(?,?,?)');
  // demo prices: edit in Admin
  foreach ([['Mosquito net','Free of charge',0],['Contraceptives','Free of charge',0],['Vaccination','Free of charge',0],
    ['Naturopath advice','Herbal medicine',5000],['Herbal medicine','Herbal medicine',3000],['Herbal preparation','Herbal medicine',4000],
    ['Drugs and equipment','Low prices',2500],['Family and baby pack','Low prices',15000],['Direct consultation','Low prices',10000]] as $r) $i->execute($r);
  // import the old hard-coded symptoms table
  $html = @file_get_contents(__DIR__.'/../data/symptoms.html') ?: '';
  $html = preg_replace(['/<br\s*\/?>/i','/<\/(h3|div)>/i'], "\n", $html);
  $d = new DOMDocument(); libxml_use_internal_errors(true); $d->loadHTML('<?xml encoding="UTF-8">'.$html);
  $c = $db->prepare('INSERT INTO conditions(name,body) VALUES(?,?)');
  foreach ($d->getElementsByTagName('tr') as $tr) {
    $td = $tr->getElementsByTagName('td');
    if ($td->length < 2) continue;
    $c->execute([trim($td[0]->textContent), trim(preg_replace('/\n\s*\n+/', "\n\n", $td[1]->textContent))]);
  }
  $db->commit();
}
