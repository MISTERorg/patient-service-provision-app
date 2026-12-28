<?php
function migrate(): void {
  db()->exec("CREATE TABLE IF NOT EXISTS messages(id INTEGER PRIMARY KEY, user_id INT, staff INT, body TEXT, created TEXT DEFAULT CURRENT_TIMESTAMP);
  CREATE TABLE IF NOT EXISTS donations(id INTEGER PRIMARY KEY, user_id INT, amount INT, method TEXT, ref TEXT, status TEXT DEFAULT 'to verify');
  CREATE TABLE IF NOT EXISTS doctors(id INTEGER PRIMARY KEY, name TEXT, specialty TEXT, centre TEXT);
  CREATE TABLE IF NOT EXISTS applications(id INTEGER PRIMARY KEY, user_id INT, message TEXT);
  CREATE TABLE IF NOT EXISTS attempts(email TEXT, at INT);");
  foreach (['centres'=>'approved INT DEFAULT 1','orders'=>'ref TEXT'] as $t=>$col)
    if (!in_array(strtok($col,' '), array_column(run("PRAGMA table_info($t)")->fetchAll(),'name'))) db()->exec("ALTER TABLE $t ADD COLUMN $col");
  if (getenv('DEMO')) demo();
}
function throttle(string $mail): void {
  if (getenv('DEMO') && str_ends_with($mail,'@demo.test')) return;
  run('DELETE FROM attempts WHERE at<?',[time()-900]);
  if (run('SELECT COUNT(*) FROM attempts WHERE email=?',[$mail])->fetchColumn() >= 8) go('login','Too many attempts. Try again in 15 minutes.');
  run('INSERT INTO attempts VALUES(?,?)',[$mail,time()]);
}
function handle(string $a, array $u, int $id): void {
  if (getenv('DEMO') && in_array($a,['password','reset'])) go('home','Disabled in the public demo.');
  if ($a==='chat' && post('body')) { run('INSERT INTO messages(user_id,staff,body) VALUES(?,0,?)',[$u['id'],mb_substr(post('body'),0,2000)]); go('chat'); }
  if ($a==='donate') {
    if ((int)post('amount')<1 || !post('ref')) go('donate','Enter an amount and the transaction reference.');
    run('INSERT INTO donations(user_id,amount,method,ref) VALUES(?,?,?,?)',[$u['id'],(int)post('amount'),post('method'),post('ref')]); go('donate','Thank you. We will verify your donation.');
  }
  if ($a==='pay') { run("UPDATE orders SET ref=?,status='payment submitted' WHERE id=? AND user_id=? AND status='awaiting payment' AND ?<>''",[post('ref'),$id,$u['id'],post('ref')]); go('account'); }
  if ($a==='suggest') { run('INSERT INTO centres(name,city,lat,lng,approved) VALUES(?,?,?,?,0)',[post('name'),post('city'),(float)post('lat'),(float)post('lng')]); go('join','Sent for review.'); }
  if ($a==='apply' && post('message')) { run('INSERT INTO applications(user_id,message) VALUES(?,?)',[$u['id'],post('message')]); go('join','Application sent.'); }
  if ($a==='password') {
    if (!password_verify(post('old'),$u['pass']) || strlen(post('new'))<8) go('account','Check your current password. The new one needs 8+ characters.');
    run('UPDATE users SET pass=? WHERE id=?',[password_hash(post('new'),PASSWORD_DEFAULT),$u['id']]); go('account','Password changed.');
  }
  if (!$u['admin']) return;
  if ($a==='reply' && post('body')) run('INSERT INTO messages(user_id,staff,body) VALUES(?,1,?)',[$id,post('body')]);
  elseif ($a==='approve') run('UPDATE centres SET approved=1 WHERE id=?',[$id]);
  elseif ($a==='paid') run("UPDATE orders SET status='paid' WHERE id=?",[$id]);
  elseif ($a==='received') run("UPDATE donations SET status='received' WHERE id=?",[$id]);
  elseif ($a==='doctor') run('INSERT INTO doctors(name,specialty,centre) VALUES(?,?,?)',[post('name'),post('specialty'),post('centre')]);
  elseif ($a==='reset') {
    $tmp=bin2hex(random_bytes(5));
    $n=run('UPDATE users SET pass=? WHERE email=?',[password_hash($tmp,PASSWORD_DEFAULT),strtolower(post('email'))])->rowCount();
    go('admin',$n?"Temporary password: $tmp":'No such user.');
  } else return;
  go('admin','Saved.');
}
function form(string $a, array $fields, string $label, int $id=0): void {
  echo '<form method="post" class="card">'.csrf()."<input type=hidden name=a value=$a><input type=hidden name=id value=$id>";
  foreach ($fields as $n=>$l) echo "<label>$l".(in_array($n,['body','message'])?"<textarea name=$n required></textarea>":
    ($n==='method'?'<select name=method><option>Orange Money</option><option>MTN MoMo</option></select>':
    "<input name=$n ".(in_array($n,['old','new'])?'type=password':'').' required>')).'</label>';
  echo "<button>$label</button></form>";
}
function thread(int $id): void {
  foreach (run('SELECT * FROM messages WHERE user_id=? ORDER BY id',[$id]) as $m) echo '<div class="row"><span><b>'.($m['staff']?'Care team':'Patient').':</b> '.e($m['body']).'</span><small>'.e($m['created']).' UTC</small></div>';
}
function page(string $p, ?array $u): bool {
  if (in_array($p,['chat','donate','join']) && !$u) { echo '<p class="msg">Please <a href="?p=login">log in</a> to use this page.</p>'; return true; }
  if ($p==='chat') { echo '<h1>Chat with the care team</h1><p class="warn">Not for emergencies. Replies may take time.</p>'; thread($u['id']); form('chat',['body'=>'Message'],'Send'); }
  elseif ($p==='donate') { echo '<h1>Donate</h1><p>Send your gift by mobile money, then record the reference here.</p>'; form('donate',['amount'=>'Amount (XAF)','method'=>'Method','ref'=>'Transaction reference'],'Record donation'); }
  elseif ($p==='join') { echo '<h1>Join us</h1><h2>Add your centre</h2>'; form('suggest',['name'=>'Name','city'=>'City','lat'=>'Latitude','lng'=>'Longitude'],'Submit'); echo '<h2>Recruitment and internships</h2>'; form('apply',['message'=>'Your skills and availability'],'Apply'); }
  elseif ($p==='doctors') {
    $q=is_string($_GET['q']??'')?($_GET['q']??''):'';
    echo '<h1>Find a doctor</h1><form><input type="hidden" name="p" value="doctors"><input name="q" value="'.e($q).'" placeholder="Name or specialty"></form>';
    foreach (run('SELECT * FROM doctors WHERE name LIKE ? OR specialty LIKE ?',["%$q%","%$q%"]) as $d) echo '<div class="row">'.e("{$d['name']} · {$d['specialty']} · {$d['centre']}").'<a href="?p=centres">Book</a></div>';
  }
  elseif ($p==='help') echo '<h1>Help and advice</h1><p><a href="https://www.who.int/health-topics">WHO health topics</a></p><p><a href="?p=symptoms">Symptoms guide</a></p><p><a href="?p=chat">Ask the care team</a></p>';
  elseif ($p==='emergency') echo '<h1>Emergency</h1><p class="warn">'.(EMERGENCY?'Call <a href="tel:'.e(EMERGENCY).'">'.e(EMERGENCY).'</a> now.':'Call your local emergency number or go to the nearest hospital now.').'</p><p><a href="?p=centres">Find a centre</a></p>';
  elseif ($p==='account' && $u) {
    echo '<h1>'.e($u['name']).'</h1><h2>Appointments</h2>';
    foreach (run('SELECT a.*,c.name FROM appointments a JOIN centres c ON c.id=a.centre_id WHERE user_id=? ORDER BY day',[$u['id']]) as $r) echo '<div class="row">'.e("{$r['day']} · {$r['name']} · {$r['status']}").'</div>';
    chart('Your orders by month (XAF)',"SELECT strftime('%Y-%m',created) k, SUM(total) n FROM orders WHERE user_id=? GROUP BY k ORDER BY k",[$u['id']]);
    echo '<h2>Orders</h2>';
    foreach (run('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC',[$u['id']]) as $r) {
      echo '<div class="row">'.e("#{$r['id']} · {$r['lines']} · {$r['method']} · {$r['status']}").' · '.money($r['total']).'</div>';
      if ($r['status']==='awaiting payment' && $r['total'] && $r['method']!=='Pay at centre') form('pay',['ref'=>'Transaction reference'],'Submit payment',$r['id']);
    }
    echo '<h2>Change password</h2>'; form('password',['old'=>'Current password','new'=>'New password'],'Change');
  }
  else return false;
  return true;
}
function admin_extra(): void {
  foreach (['approve'=>["SELECT id, name||' · '||city t FROM centres WHERE approved=0",'Centres to approve'],
    'paid'=>["SELECT id, '#'||id||' · '||total||' XAF · '||method||' · '||ref t FROM orders WHERE status='payment submitted'",'Payments to verify'],
    'received'=>["SELECT id, amount||' XAF · '||method||' · '||ref t FROM donations WHERE status='to verify'",'Donations to verify']] as $a=>[$sql,$title]) {
    echo "<h2>$title</h2>"; foreach (run($sql) as $r) echo '<div class="row">'.e($r['t']).btn($a,$r['id'],'Confirm').'</div>';
  }
  echo '<h2>Applications</h2>'; foreach (run('SELECT u.name,u.email,a.message FROM applications a JOIN users u ON u.id=a.user_id') as $r) echo '<div class="row">'.e("{$r['name']} ({$r['email']}): {$r['message']}").'</div>';
  echo '<h2>Chats</h2>'; foreach (run('SELECT DISTINCT u.id,u.name FROM messages m JOIN users u ON u.id=m.user_id') as $r) { echo '<details><summary>'.e($r['name']).'</summary>'; thread($r['id']); form('reply',['body'=>'Reply'],'Send',$r['id']); echo '</details>'; }
  echo '<h2>Add doctor</h2>'; form('doctor',['name'=>'Name','specialty'=>'Specialty','centre'=>'Centre'],'Add');
  echo '<h2>Reset a password</h2>'; form('reset',['email'=>'User email'],'Reset');
}

function carousel(): void {
  echo '<section class="carousel" aria-roledescription="carousel" aria-label="Highlights"><div class="track" tabindex="0">';
  foreach ([[3,'Free vaccination','centres','Book a visit'],[8,'Care for the whole family','home#catalog','See services'],[5,'Herbal medicine advice','chat','Ask the team'],[1,'Free mosquito nets','home#catalog','See services']] as [$img,$title,$to,$cta])
    echo "<div class=slide><img src=img/$img.jpg alt='' loading=lazy><div><h2>$title</h2><a class=cta href=\"?p=$to\">$cta</a></div></div>";
  echo '</div><div class="controls"><button type="button" data-go="-1" aria-label="Previous">‹</button><span class="dots"></span><button type="button" data-go="1" aria-label="Next">›</button><button type="button" data-pause aria-label="Pause or play">❚❚</button></div></section>';
}
function stats(): void {
  echo '<div class="stats">';
  foreach (['Services'=>'items','Symptom guides'=>'conditions','Centres'=>'centres WHERE approved=1','Doctors'=>'doctors'] as $label=>$from)
    if ($n=(int)run("SELECT COUNT(*) FROM $from")->fetchColumn()) echo "<div><b data-count=$n>$n</b><span>$label</span></div>";
  echo '</div>';
}
function chart(string $title, string $sql, array $args=[]): void {
  $rows=run($sql,$args)->fetchAll(); $max=max([1,...array_column($rows,'n')]);
  echo '<figure class="chart"><figcaption>'.e($title).'</figcaption>';
  if (!$rows) echo '<p>No data yet.</p>';
  foreach ($rows as $r) echo '<div class="bar"><span>'.e($r['k']).'</span><i style="--w:'.round($r['n']/$max*100).'%"></i><b>'.number_format($r['n']).'</b></div>';
  echo '</figure>';
}
function dashboard(): void {
  echo '<div class="charts">';
  chart('Appointments by status','SELECT status k, COUNT(*) n FROM appointments GROUP BY status');
  chart('Orders by payment method','SELECT method k, COUNT(*) n FROM orders GROUP BY method');
  chart('Paid orders by month (XAF)',"SELECT strftime('%Y-%m',created) k, SUM(total) n FROM orders WHERE status='paid' GROUP BY k ORDER BY k");
  chart('Donations received (XAF)',"SELECT method k, SUM(amount) n FROM donations WHERE status='received' GROUP BY method");
  echo '</div>';
}

function demo(): void {
  if (run("SELECT 1 FROM users WHERE email='patient@demo.test'")->fetch()) return;
  foreach ([['Demo Patient','patient@demo.test',0],['Demo Admin','admin@demo.test',1]] as [$n,$m,$a])
    run('INSERT INTO users(name,email,pass,admin) VALUES(?,?,?,?)',[$n,$m,password_hash('demo1234',PASSWORD_DEFAULT),$a]);
  run("INSERT INTO centres(name,city,lat,lng) VALUES('Central Clinic (demo)','Yaounde',3.8667,11.5167),('Harbour Clinic (demo)','Douala',4.0511,9.7679)");
  run("INSERT INTO doctors(name,specialty,centre) VALUES('Dr. A (demo)','General medicine','Central Clinic (demo)'),('Dr. B (demo)','Paediatrics','Harbour Clinic (demo)')");
}
