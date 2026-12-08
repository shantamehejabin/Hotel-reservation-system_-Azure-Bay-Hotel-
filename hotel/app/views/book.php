<h1>Confirm your stay</h1><div class="card"><h3>Room <?=e($room['room_number'])?> &middot; <?=e($room['name'])?></h3>
<p><?=e($in)?> to <?=e($out)?> &middot; <?=$n?> night<?=$n==1?'':'s'?> &middot; <?=e($g)?> guest<?=$g==1?'':'s'?></p>
<p><?=$n?> x <?=CUR.number_format($room['base_price'],2)?> + <?=TAX*100?>% tax</p><p class="price">Total <?=CUR.number_format($total,2)?></p>
<form method="post"><?=field()?><input type="hidden" name="room" value="<?=$room['id']?>"><input type="hidden" name="check_in" value="<?=e($in)?>"><input type="hidden" name="check_out" value="<?=e($out)?>"><input type="hidden" name="guests" value="<?=e($g)?>"><button>Confirm booking</button></form></div>
