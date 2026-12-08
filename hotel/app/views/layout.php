<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Azure Bay Hotel</title><link rel="stylesheet" href="/assets/style.css"></head><body>
<header><a class="logo" href="/">Azure Bay</a><nav><a href="/">Rooms</a>
<?php if(user()):?><?php if(user()['role']!=='customer'):?><a href="/staff">Front desk</a><?php endif;?><?php if(user()['role']==='admin'):?><a href="/admin/rooms">Manage rooms</a><?php endif;?><a href="/account">My bookings</a><a href="/logout">Log out (<?=e(user()['name'])?>)</a>
<?php else:?><a href="/login">Log in</a><a class="btn" href="/register">Create account</a><?php endif;?></nav></header>
<main><?php if($f=flash()):?><p class="flash" role="status"><?=e($f)?></p><?php endif;?><?=$c?></main>
<footer>Azure Bay Hotel &middot; semester project demo</footer></body></html>
