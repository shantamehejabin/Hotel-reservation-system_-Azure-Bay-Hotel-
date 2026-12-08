<section class="hero"><h1>A quiet room on the bay</h1><p>Pick your dates and see exactly which rooms are free tonight and beyond.</p>
<form method="get" class="search"><label>Check-in<input type="date" name="check_in" value="<?=e($in)?>" min="<?=date('Y-m-d')?>" required></label><label>Check-out<input type="date" name="check_out" value="<?=e($out)?>" required></label><label>Guests<input type="number" name="guests" min="1" max="6" value="<?=e($g)?>"></label><button>Find rooms</button></form></section>
<?php if($err):?><p class="err"><?=e($err)?></p><?php elseif($r!==null):?>
<h2><?=count($r)?> room<?=count($r)==1?'':'s'?> available</h2>
<?php if(!$r):?><p>No rooms are free for those dates. Try different dates or fewer guests.</p><?php endif;?>
<div class="grid"><?php foreach($r as $x):?><article class="card"><h3>Room <?=e($x['room_number'])?> &middot; <?=e($x['name'])?></h3><p><?=e($x['description'])?></p><p class="price"><?=CUR.number_format($x['base_price'],2)?> <small>per night</small></p>
<a class="btn" href="/book?room=<?=$x['id']?>&check_in=<?=e($in)?>&check_out=<?=e($out)?>&guests=<?=e($g)?>">Book this room</a></article><?php endforeach;?></div>
<?php else:?><h2>Our room types</h2><div class="grid"><?php foreach($types as $t):?><article class="card"><h3><?=e($t['name'])?></h3><p><?=e($t['description'])?></p><p class="price"><?=CUR.number_format($t['base_price'],2)?> <small>per night &middot; sleeps <?=e($t['capacity'])?></small></p></article><?php endforeach;?></div><?php endif;?>
