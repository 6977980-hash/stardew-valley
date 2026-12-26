<?php
/**
 * Honey Profit Calculator: the best flower for Bee Houses in each season.
 *
 * @var array $answers
 * @package Stardew_Tools
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/_controls.php';

$hs    = isset( $answers['honey']['seasons'] ) ? $answers['honey']['seasons'] : array();
$rules = Stardew_Tools\Data::get( 'honey' );
$rules = $rules ? $rules['rules'] : array();
$g     = function ( $n ) {
	return number_format( (int) $n ) . 'g';
};
$crop_link = function ( $r ) {
	$url = $r['id'] ? Stardew_Tools\Entities::url( 'crops', $r['id'] ) : '';
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $r['name'] ) . '</a>' : esc_html( $r['name'] );
};
?>
<div class="answer">
	<?php if ( $hs && $rules ) : ?>
	<p class="answer__lead"><strong>Short answer:</strong> the best flower for honey is <strong><?php echo $crop_link( $hs['fall'][0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $crop_link. ?></strong> in Fall: each honey sells for <?php echo esc_html( $g( $hs['fall'][0]['price'] ) ); ?> (<?php echo esc_html( $g( $hs['fall'][0]['artisan'] ) ); ?> with Artisan). In Summer it is <?php echo $crop_link( $hs['summer'][0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> (<?php echo esc_html( $g( $hs['summer'][0]['price'] ) ); ?>) and in Spring <?php echo $crop_link( $hs['spring'][0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> (<?php echo esc_html( $g( $hs['spring'][0]['price'] ) ); ?>). Without a flower nearby you get Wild Honey for <?php echo esc_html( $g( $rules['wild_price']['value'] ) ); ?>.</p>
	<p>A Bee House fills in <?php echo (int) $rules['nights']['value']; ?> nights and one flower can serve every Bee House within <?php echo (int) $rules['range']['value']; ?> tiles, so you need one plant, not a field. Leave the flower unpicked.</p>
	<?php endif; ?>
</div>

<form class="tool-form" id="honey-form" novalidate>
	<fieldset>
		<legend>Your Bee Houses</legend>
		<div class="field-grid">
			<?php
			stardew_tools_select(
				'season',
				'Season',
				array(
					'spring' => 'Spring',
					'summer' => 'Summer',
					'fall'   => 'Fall',
				),
				'spring'
			);
			stardew_tools_number( 'houses', 'Bee Houses', 10, 1, 2000 );
			stardew_tools_number( 'first', 'First day you can collect honey', 5, 1, 28, 'Day 5 if you place them on day 1. Day 1 if they already hold honey from last season.' );
			stardew_tools_number( 'planted', 'Day you plant the flower', 1, 1, 28 );
			?>
		</div>
		<div class="check-row">
			<?php
			stardew_tools_checkbox( 'artisan', 'Artisan (+40%)' );
			stardew_tools_checkbox( 'mead', 'Make Mead from honey that sells for less than Mead' );
			?>
		</div>
	</fieldset>
	<?php stardew_tools_form_actions(); ?>
</form>
<?php stardew_tools_noscript(); ?>

<section class="tool-results" aria-labelledby="results-heading">
	<h2 id="results-heading">Best flower for your Bee Houses</h2>
	<p class="result-assumes" data-assumes></p>
	<p class="result-summary" data-summary role="status" aria-live="polite"></p>
	<div data-pick></div>
	<div class="table-wrap" data-results></div>
</section>

<?php stardew_tools_ad( 'below-result' ); ?>

<?php if ( $rules ) : ?>
<section class="tool-explain">
	<h2>How honey works</h2>
	<ul>
		<li><strong>Price:</strong> <?php echo esc_html( $g( $rules['wild_price']['value'] ) ); ?> plus <?php echo (int) $rules['flower_factor']['value']; ?> times the flower's own base price. The quality of the flower does not matter.</li>
		<li><strong>Time:</strong> <?php echo (int) $rules['nights']['value']; ?> nights, and the next honey starts only when you collect the last one. Visit every <?php echo (int) $rules['nights']['value']; ?> days or you lose time.</li>
		<li><strong>The flower decides on the day you collect.</strong> Honey that is ready a few days before the flower blooms can wait inside the Bee House and becomes flower honey. The result says when waiting pays.</li>
		<li><strong>Range:</strong> the flower must be fully grown, unpicked and within <?php echo (int) $rules['range']['value']; ?> tiles, counted in steps, not diagonally (<?php echo (int) $rules['range_tiles']['value']; ?> tiles around the Bee House). A flower in a Garden Pot counts too. If two kinds are in range, the closest one is used.</li>
		<li><strong>Place:</strong> Bee Houses work outdoors on your farm in Spring, Summer and Fall, and all year on the Ginger Island farm. They make nothing in Winter on the main farm, and nothing indoors, the greenhouse included.</li>
		<li><strong>Mead:</strong> one honey of any kind makes Mead worth <?php echo esc_html( $g( $rules['mead_price']['value'] ) ); ?> in a Keg after <?php echo (int) $rules['mead_hours']['value']; ?> hours. Use Wild Honey and cheap flower honey for it. Poppy and Fairy Rose honey sell for more than Mead, so sell those as they are.</li>
	</ul>
	<h3>Assumptions</h3>
	<ul>
		<li>You collect on the exact day the honey is ready, and all Bee Houses are in range of a flower. The tool counts one flower for each <?php echo (int) $rules['range_tiles']['value']; ?> Bee Houses, which is the most that fit; plant more if yours are spread out.</li>
		<li>Seeds come from the cheaper of Pierre's and JojaMart and are taken off the total. The Bee Houses themselves are not: each needs 40 Wood, 8 Coal, 1 Iron Bar and 1 Maple Syrup (recipe at Farming level 3).</li>
		<li>Honey left inside on day 28 is not counted. It is still there on day 1 of the next season.</li>
		<li>A Sunflower planted in Summer lives on into Fall, so it can give flower honey from Fall 1. The tool counts only flowers planted this season.</li>
	</ul>
</section>
<?php endif; ?>
<?php
$ref = array();
foreach ( $hs as $season => $rows ) {
	foreach ( $rows as $r ) {
		$ref[] = array(
			array( 'html' => $crop_link( $r ) ),
			ucfirst( $season ),
			$g( $r['price'] ),
			$g( $r['artisan'] ),
			$r['bloom'] ? 'Day ' . (int) $r['bloom'] : '–',
			(int) $r['honeys'] . ( $r['id'] ? ' (' . (int) $r['flower_honeys'] . ' flower)' : '' ),
			$g( $r['per_house'] ),
		);
	}
}
stardew_tools_reference_table(
	'ref-honey',
	'Honey prices by flower',
	'One Bee House placed on day 1 with the flower planted the same day, sold as honey without Artisan. Seeds are not taken off here.',
	'Honey price and gold per Bee House in one season',
	array( 'Flower', 'Season', '#Honey price', '#With Artisan', '#Blooms', '#Honeys', '#Gold per Bee House' ),
	$ref
);
