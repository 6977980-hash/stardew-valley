<?php
/**
 * All-animals index.
 *
 * @var array    $all
 * @var callable $tool_url
 * @var callable $guide_url
 * @var callable $gold
 * @var callable $link
 * @package Stardew_Tools
 */

defined( 'ABSPATH' ) || exit;

$rows = $all['animals'];
uasort(
	$rows,
	function ( $a, $b ) {
		return $b['full']['raw'] <=> $a['full']['raw'];
	}
);
$ids = array_keys( $rows );
$top = $rows[ $ids[0] ];
?>
<div class="answer">
	<p class="answer__lead"><strong>Short answer:</strong> there are <?php echo (int) count( $rows ); ?> farm animals. Selling their products raw at full friendship, <?php echo esc_html( $top['name'] ); ?> earns the most at <?php echo esc_html( $gold( $top['full']['raw'] ) ); ?> a day. Made into artisan goods by an Artisan player, the order can change, so both columns are below.</p>
</div>

<h2>Every animal, ranked</h2>
<div class="table-wrap" tabindex="0" role="region" aria-label="Table: scrolls sideways on small screens">
<table class="results-table">
	<caption>Farm animals at five hearts, best raw income first</caption>
	<thead><tr><th scope="col">Animal</th><th scope="col">Building</th><th scope="col">Price</th><th scope="col">Gold a day, raw</th><th scope="col">Gold a day, artisan goods</th><th scope="col">Pays back in, raw</th><th scope="col">Pays back in, best case</th></tr></thead>
	<tbody>
	<?php foreach ( $rows as $id => $a ) : ?>
		<tr>
			<th scope="row"><?php echo $link( 'animals', $id, $a['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $link. ?></th>
			<td><?php echo esc_html( ucfirst( $a['building'] ) ); ?></td>
			<td><?php echo $a['price'] ? esc_html( $gold( $a['price'] ) ) : '—'; ?></td>
			<td><?php echo esc_html( $gold( $a['full']['raw'] ) ); ?></td>
			<td><?php echo esc_html( $gold( $a['full']['processed'] ) ); ?></td>
			<td><?php echo $a['payback_days_raw'] ? esc_html( number_format( $a['payback_days_raw'] ) ) . ' days' : '—'; ?></td>
			<td><?php echo $a['payback_days_best_case'] ? esc_html( number_format( $a['payback_days_best_case'] ) ) . ' days' : '—'; ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
</div>
<p class="table-note">Raw means selling what the animal produces as it is. Best case means the artisan goods made from it with the Artisan profession, so it is the faster of the two paybacks.</p>

<h2 id="how-we-count">Reading the table</h2>
<p>Figures assume five hearts of friendship and maximum happiness, an average day of luck, and no hay costs. Payback is the animal's price divided by its daily income, so it ignores the building and the weeks it takes to reach full friendship.<?php $prices_u = Stardew_Tools\Entities::prices_url(); ?><?php echo $prices_u ? ' For payback that includes the Coop or Barn, and what each building level costs, see <a href="' . esc_url( $prices_u ) . '">Stardew Valley Animal Prices</a>.' : ''; ?> Animals with no price are not sold in a shop. If you are choosing between a coop and a barn first, compare the top row of each building here, then check your own numbers in the <a href="<?php echo esc_url( $tool_url( 'animal-profit-calculator' ) ); ?>">Animal Profit Calculator</a>. For pigs in particular, <a href="<?php echo esc_url( $guide_url( 'are-pigs-worth-it' ) ); ?>">Are pigs worth it?</a> goes through the conditions.</p>
<p>The animal pages use the same rules. Friendship is counted in hearts of 200 points, up to five, and raises product quality (and the chance of a large product), so income climbs as you pet and feed an animal. Payback with the building counts the building's gold only: its wood and stone can be gathered, and hay and the days before five hearts are left out. Artisan goods include the Artisan profession's +40%, which raw products don't get, and a machine runs all day, so a figure below one machine per animal means one machine serves several animals.</p>

<p><a href="<?php echo esc_url( Stardew_Tools\Entities::csv_url( 'stardew-farm-animals.csv' ) ); ?>" download>Download this table as CSV</a>, or see all <a href="<?php echo esc_url( home_url( '/data/' ) ); ?>">data downloads</a>.</p>

<h2>Related</h2>
<ul class="related-list">
	<li><a href="<?php echo esc_url( $tool_url( 'animal-profit-calculator' ) ); ?>">Animal Profit Calculator</a><span>Hearts, mood and professions.</span></li>
	<?php if ( $guide_url( 'most-profitable-animals' ) ) : ?>
	<li><a href="<?php echo esc_url( $guide_url( 'most-profitable-animals' ) ); ?>">Most Profitable Animals</a><span>Every animal per day and per building, and which to buy first.</span></li>
	<?php endif; ?>
	<?php if ( $prices_u ) : ?>
	<li><a href="<?php echo esc_url( $prices_u ); ?>">Animal Prices</a><span>Prices, Coop and Barn costs, payback with the building.</span></li>
	<?php endif; ?>
	<li><a href="<?php echo esc_url( $tool_url( 'fish-pond-calculator' ) ); ?>">Fish Pond Calculator</a><span>Another way to earn from a building.</span></li>
</ul>
