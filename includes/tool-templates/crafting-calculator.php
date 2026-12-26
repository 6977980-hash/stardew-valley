<?php
/**
 * Crafting Calculator with shopping list.
 *
 * @package Stardew_Tools
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/_controls.php';

$crafting = Stardew_Tools\Data::get( 'crafting' );
$recipes  = array();
foreach ( $crafting ? $crafting['recipes'] : array() as $r ) {
	$recipes[ $r['id'] ] = $r['name'];
}
asort( $recipes );
// Year 1 and Year 2+ prices of the raw materials whose shop price rises, for the short answer.
$rises = array();
foreach ( $crafting && ! empty( $crafting['shop_prices'] ) ? $crafting['shop_prices'] : array() as $p ) {
	if ( isset( $p['price_year2'] ) && in_array( $p['id'], array( 'wood', 'coal' ), true ) ) {
		$rises[] = $p['name'] . ' ' . (int) $p['price'] . 'g, ' . (int) $p['price_year2'] . 'g from Year 2';
	}
}
?>
<div class="answer">
	<p class="answer__lead"><strong>Short answer:</strong> pick what you want to craft and how many. The calculator breaks bars and other made ingredients down to the ore, wood and stone you need to gather, and prices the parts the shops sell. There are <?php echo (int) count( $recipes ); ?> recipes.</p>
	<p>Prices start at Year 1 shop prices<?php echo $rises ? ' (' . esc_html( implode( '; ', $rises ) ) . ')' : ''; ?>; tick "Year 2 or later" for the higher prices Robin and Clint charge from Year 2. Add several things to build one shopping list. Your list is saved in this browser.</p>
</div>

<form class="tool-form" id="craft-form" novalidate>
	<fieldset>
		<legend>What to craft</legend>
		<div class="field-grid">
			<?php
			stardew_tools_select( 'recipe', 'Recipe', $recipes, 'crab-pot' );
			stardew_tools_number( 'qty', 'How many', 1, 1, 999 );
			?>
		</div>
		<div class="form-actions">
			<button type="button" class="button" data-add>Add to list</button>
		</div>
	</fieldset>
	<fieldset>
		<legend>Your game</legend>
		<div class="check-row">
			<?php
			stardew_tools_checkbox( 'trapper', 'Trapper profession (cheaper Crab Pots)' );
			stardew_tools_checkbox( 'year2', 'Year 2 or later (shop prices)' );
			?>
		</div>
	</fieldset>
	<?php stardew_tools_form_actions(); ?>
</form>
<?php stardew_tools_noscript(); ?>

<section class="tool-results" aria-labelledby="results-heading">
	<h2 id="results-heading">Shopping list</h2>
	<div data-list></div>
	<p class="result-assumes" data-assumes></p>
	<p class="result-summary" data-summary role="status" aria-live="polite"></p>
	<div class="table-wrap" tabindex="0" role="region" aria-label="Results table" data-results></div>
	<div class="table-wrap" tabindex="0" role="region" aria-label="Made ingredients" data-made></div>
</section>

<?php stardew_tools_ad( 'below-result' ); ?>

<section class="tool-explain">
	<h2>How the list is worked out</h2>
	<ul>
		<li><strong>Made ingredients:</strong> an Iron Bar is five Iron Ore and a Coal from a furnace, so a Crab Pot's three bars turn into 15 ore and 3 coal. Where one craft makes several items (Fertilizer, Fences), crafts are rounded up.</li>
		<li><strong>Prices:</strong> only items a shop always sells get a price. Wood, Stone, Copper Ore, Iron Ore, Gold Ore, Coal and a few more are priced; things you find or catch aren't, so the total is what you would pay if you bought everything on offer.</li>
		<li><strong>Coal:</strong> every smelting run uses one Coal, whatever the metal.</li>
		<?php $br_url = Stardew_Tools\Entities::url( 'bundles', 'boiler-room' ); ?>
		<?php if ( $br_url ) : ?>
		<li><strong>Before you spend your first bars:</strong> the Blacksmith's Bundle in the <a href="<?php echo esc_url( $br_url ); ?>">Boiler Room</a> takes one Copper Bar, one Iron Bar and one Gold Bar, so keep one of each.</li>
		<?php endif; ?>
	</ul>
	<h3>Assumptions</h3>
	<ul>
		<li>Furnace time and fuel aren't counted. Smelting takes 30 minutes for copper up to 8 hours for iridium.</li>
		<li>Refined Quartz is smelted from Quartz. Recycling a Broken CD or Broken Glasses also works but isn't used here.</li>
	</ul>
</section>
<?php
$ref = array();
foreach ( isset( $answers['tables']['crafting'] ) ? $answers['tables']['crafting'] : array() as $row ) {
	$ref[] = array( $row['name'], implode( ', ', $row['ingredients'] ), $row['obtained'] );
}
stardew_tools_reference_table(
	'ref-crafting',
	'Crafting recipes for farm machines and sprinklers',
	'The ingredients for one of each machine players plan around, and where the recipe comes from. Add them to the calculator above to turn bars into ore and coal and see the total for any number.',
	'Ingredients for common farm machines and sprinklers',
	array( 'Item', 'Ingredients', 'Recipe from' ),
	$ref
);
