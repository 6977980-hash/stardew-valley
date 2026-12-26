<?php
/**
 * Best crops by season: a ranked, server-rendered table (works without JavaScript and is what
 * search engines read). The form re-ranks it for your farming level, fertilizer and Tiller.
 *
 * @var array $tool
 * @var array $answers
 * @package Stardew_Tools
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/_controls.php';

$season = $tool['season'];
$rows   = isset( $answers['best_crops'][ $season ] ) ? $answers['best_crops'][ $season ] : array();
$label  = 'greenhouse' === $season ? 'greenhouse' : ucfirst( $season );
$g      = function ( $n ) {
	return number_format( (int) round( $n ) ) . 'g';
};
$shops  = array(
	'pierre'   => "Pierre's",
	'jojamart' => 'JojaMart',
	'oasis'    => 'Oasis',
);
$top    = array_slice( $rows, 0, 3 );
// Crops whose seeds Pierre sells only from Year 2 (data/year-one.json), tagged "Year 2+".
$year_one = Stardew_Tools\Data::get( 'year-one' );
$year2    = array();
foreach ( $year_one ? $year_one['pierre_year2_seeds'] : array() as $y2 ) {
	$year2[ $y2['crop'] ] = true;
}
$year2_rows = array_values(
	array_filter(
		$rows,
		function ( $r ) use ( $year2 ) {
			return isset( $year2[ $r['id'] ] ) && 'pierre' === $r['seed_source'];
		}
	)
);
?>
<div class="answer">
	<?php
	$gh_best = 'greenhouse' === $season && ! empty( $answers['greenhouse']['raw'][0] ) ? $answers['greenhouse']['raw'][0] : null;
	if ( $gh_best && count( $top ) >= 3 ) :
		$gh_url = Stardew_Tools\Entities::url( 'crops', $gh_best['id'] );
		?>
	<p class="answer__lead"><strong>Short answer:</strong> <?php echo $gh_url ? '<a href="' . esc_url( $gh_url ) . '">' . esc_html( $gh_best['name'] ) . '</a>' : esc_html( $gh_best['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped here. ?> is the best greenhouse crop overall: about <?php echo esc_html( $g( $gh_best['per_tile'] ) ); ?> per tile a year sold raw once the plants are grown, but no shop sells its seeds (you make them in a Seed Maker). Among seeds you can buy every day, the most profitable per tile, planted on day 1 and replanted all year, are <strong><?php echo esc_html( $top[0]['name'] ); ?></strong> (<?php echo esc_html( $g( $top[0]['profit'] ) ); ?>), <?php echo esc_html( $top[1]['name'] ); ?> (<?php echo esc_html( $g( $top[1]['profit'] ) ); ?>) and <?php echo esc_html( $top[2]['name'] ); ?> (<?php echo esc_html( $g( $top[2]['profit'] ) ); ?>), sold raw with no professions or fertilizer.</p>
	<?php elseif ( count( $top ) >= 3 ) : ?>
	<p class="answer__lead"><strong>Short answer:</strong> planted on day 1<?php echo 'greenhouse' === $season ? ' and replanted all year' : ''; ?>, the most profitable <?php echo esc_html( 'greenhouse' === $season ? 'greenhouse' : strtolower( $label ) ); ?> crops per tile are <strong><?php echo esc_html( $top[0]['name'] ); ?></strong> (<?php echo esc_html( $g( $top[0]['profit'] ) ); ?>), <?php echo esc_html( $top[1]['name'] ); ?> (<?php echo esc_html( $g( $top[1]['profit'] ) ); ?>) and <?php echo esc_html( $top[2]['name'] ); ?> (<?php echo esc_html( $g( $top[2]['profit'] ) ); ?>), sold raw with no professions or fertilizer.</p>
	<?php endif; ?>
	<?php
	$year1_url  = Stardew_Tools\Guides::guide_url( 'how-to-make-money-year-1' );
	$year1_more = $year1_url ? ' A full first-year plan: <a href="' . esc_url( $year1_url ) . '">Making Money in Year 1</a>.' : '';
	// Availability: Oasis seeds need the bus repaired, so name the best crop without it.
	if ( $top && 'oasis' === $top[0]['seed_source'] ) {
		$no_bus = null;
		foreach ( $rows as $r ) {
			if ( 'oasis' !== $r['seed_source'] ) {
				$no_bus = $r;
				break;
			}
		}
		if ( $no_bus ) {
			echo '<p><strong>Year 1 note:</strong> ' . esc_html( $top[0]['name'] ) . ' seeds are sold only at the Oasis, which you can reach once the bus is repaired. Without it, the best is ' . esc_html( $no_bus['name'] ) . ' (' . esc_html( $g( $no_bus['profit'] ) ) . ')' . ( $year2_rows ? '. ' . esc_html( implode( ' and ', wp_list_pluck( $year2_rows, 'name' ) ) ) . ' seeds are sold by Pierre only from Year 2, marked "Year 2+" in the table' : '' ) . '.' . $year1_more . '</p>';
		}
	}
	if ( $year2_rows && ! ( $top && 'oasis' === $top[0]['seed_source'] ) && 'greenhouse' !== $season ) {
		echo '<p><strong>Year 1 note:</strong> Pierre sells ' . esc_html( implode( ' and ', wp_list_pluck( $year2_rows, 'name' ) ) ) . ' seeds only from Year 2, so ' . ( count( $year2_rows ) > 1 ? 'they are' : 'it is' ) . ' marked "Year 2+" in the table. In Year 1 skip ' . ( count( $year2_rows ) > 1 ? 'those rows' : 'that row' ) . '.' . $year1_more . '</p>';
	}
	if ( 'spring' === $season ) {
		$sb     = isset( $answers['best_crops_festival']['strawberry'] ) ? $answers['best_crops_festival']['strawberry'] : null;
		$sb_url = Stardew_Tools\Entities::url( 'crops', 'strawberry' );
		echo '<p>Strawberry is not in this list because its seeds are sold only at the Egg Festival (Spring 13)' . ( $sb ? ': bought there and planted the same day after the festival, a tile makes about ' . esc_html( $g( $sb['profit'] ) ) . ' by the end of Spring' : '' ) . '.' . ( $sb_url ? ' See <a href="' . esc_url( $sb_url ) . '">Strawberry</a> for a full-season planting in Year 2.' : '' ) . '</p>';
	}
	?>
	<p>Profit is sale value minus seeds over the <?php echo 'greenhouse' === $season ? 'greenhouse year (112 days)' : 'season'; ?>, with seeds bought on day 1 at the cheapest shop that sells them every day. Change your farming level, fertilizer or Tiller below and the ranking updates.<?php if ( 'greenhouse' !== $season ) : ?> Planting later in the season? Use <a href="<?php echo esc_url( Stardew_Tools\Tools::url( 'what-to-plant' ) ); ?>">What to Plant Today</a>.<?php endif; ?></p>
</div>

<?php
// Quick picks: the three answers most readers want, from the same ranked rows as the table below.
$pick_best   = $rows ? $rows[0] : null;
$pick_easy   = null;
$pick_regrow = null;
$pick_once   = null;
foreach ( $rows as $r ) {
	if ( ! $pick_easy && 'oasis' !== $r['seed_source'] && ! ( isset( $year2[ $r['id'] ] ) && 'pierre' === $r['seed_source'] ) ) {
		$pick_easy = $r;
	}
	if ( ! $pick_regrow && $r['regrows'] ) {
		$pick_regrow = $r;
	}
	if ( ! $pick_once && ! $r['regrows'] ) {
		$pick_once = $r;
	}
}
$picks = array();
$shown = array();
$add   = function ( $goal, $r, $why ) use ( &$picks, &$shown ) {
	if ( $r && ! isset( $shown[ $r['id'] ] ) ) {
		$picks[]            = array( $goal, $r, $why );
		$shown[ $r['id'] ] = true;
	}
};
$add( 'Most profit per tile', $pick_best, 'top of the full ranking below' );
if ( 'greenhouse' !== $season ) {
	$add( 'Best you can buy in Year 1', $pick_easy, "seeds sold from day 1 at Pierre's or JojaMart, no bus repair needed" );
}
$add( 'Best plant-once crop', $pick_regrow, 'regrows, so you buy seeds and plant only once' );
$add( 'Best one-harvest crop', $pick_once, 'harvested once, then the tile is free to replant' );
if ( count( $picks ) > 1 ) :
	?>
<section class="quick-picks" aria-labelledby="quick-picks-heading">
	<h2 id="quick-picks-heading">Quick picks</h2>
	<div class="table-wrap">
		<table class="results-table">
			<caption class="visually-hidden">Best <?php echo esc_html( strtolower( $label ) ); ?> crop for each goal</caption>
			<thead><tr><th scope="col">If you want</th><th scope="col">Plant</th><th scope="col" class="num">Profit / tile</th><th scope="col" class="col-hide-sm">Why</th></tr></thead>
			<tbody>
			<?php foreach ( $picks as $p ) : ?>
				<?php $p_url = Stardew_Tools\Entities::url( 'crops', $p[1]['id'] ); ?>
				<tr><th scope="row"><?php echo esc_html( $p[0] ); ?></th><td><?php echo $p_url ? '<a href="' . esc_url( $p_url ) . '">' . esc_html( $p[1]['name'] ) . '</a>' : esc_html( $p[1]['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped here. ?></td><td class="num"><?php echo esc_html( $g( $p[1]['profit'] ) ); ?></td><td class="col-hide-sm"><?php echo esc_html( $p[2] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
<?php endif; ?>

<form class="tool-form" id="best-crops-form" data-season="<?php echo esc_attr( $season ); ?>" novalidate>
	<fieldset>
		<legend>Your farm</legend>
		<div class="field-grid">
			<?php
			stardew_tools_select( 'level', 'Farming level', stardew_tools_level_options(), 0 );
			stardew_tools_select( 'fertilizer', 'Fertilizer', stardew_tools_fertilizer_options(), '' );
			?>
		</div>
		<div class="check-row">
			<?php stardew_tools_checkbox( 'tiller', 'Tiller (+10% crop price)' ); ?>
		</div>
	</fieldset>
	<?php stardew_tools_form_actions(); ?>
</form>

<section class="tool-results" aria-labelledby="results-heading">
	<h2 id="results-heading"><?php echo esc_html( 'greenhouse' === $season ? 'Greenhouse crops ranked' : $label . ' crops ranked' ); ?></h2>
	<p class="result-summary" data-summary role="status" aria-live="polite">Ranked for farming level 0, no fertilizer, no professions.</p>
	<?php $crop_base = Stardew_Tools\Entities::url( 'crops', '' ); ?>
	<div class="table-wrap" data-results<?php echo $crop_base ? ' data-crop-base="' . esc_url( $crop_base ) . '"' : ''; ?>>
		<table class="results-table">
			<caption class="visually-hidden">Profit per tile for each crop, best first</caption>
			<thead><tr><th scope="col">#</th><th scope="col">Crop</th><th scope="col" class="num">Profit / tile</th><th scope="col" class="num">Per day</th><th scope="col" class="num col-hide-sm">Harvests</th><th scope="col" class="col-hide-sm">Seeds</th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $i => $r ) : ?>
				<tr<?php echo 0 === $i ? ' class="is-best"' : ''; ?>>
					<td><?php echo (int) $i + 1; ?></td>
					<th scope="row"><?php $crop_url = Stardew_Tools\Entities::url( 'crops', $r['id'] ); ?><?php echo $crop_url ? '<a href="' . esc_url( $crop_url ) . '">' . esc_html( $r['name'] ) . '</a>' : esc_html( $r['name'] ); ?>
						<?php if ( $r['regrows'] ) : ?>
						<span class="tag">regrows</span>
						<?php endif; ?>
						<?php if ( isset( $year2[ $r['id'] ] ) && 'pierre' === $r['seed_source'] ) : ?>
						<span class="tag">Year 2+</span>
						<?php endif; ?>
						<?php if ( $r['continues'] ) : ?>
						<span class="tag">into <?php echo esc_html( implode( ', ', $r['continues'] ) ); ?></span>
						<?php endif; ?>
					</th>
					<td class="num"><strong><?php echo esc_html( $g( $r['profit'] ) ); ?></strong></td>
					<td class="num"><?php echo esc_html( number_format( $r['per_day'], 1 ) ); ?>g</td>
					<td class="num col-hide-sm"><?php echo (int) $r['harvests']; ?></td>
					<td class="col-hide-sm"><?php echo esc_html( $g( $r['seed_price'] ) . ' (' . ( isset( $shops[ $r['seed_source'] ] ) ? $shops[ $r['seed_source'] ] : $r['seed_source'] ) . ')' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

<?php stardew_tools_ad( 'below-result' ); ?>

<?php
// The last day each crop can be planted, soonest first, from the same data as the crop pages.
$ent_crops = Stardew_Tools\Data::get( 'entities' );
$deadlines = array();
$order     = array( 'spring' => 0, 'summer' => 28, 'fall' => 56, 'winter' => 84 );
foreach ( 'greenhouse' !== $season && $ent_crops ? $ent_crops['crops'] : array() as $cid => $c ) {
	if ( ! empty( $c['deadline'] ) && in_array( $season, $c['seasons'], true ) ) {
		$deadlines[ $cid ] = $c;
	}
}
uasort(
	$deadlines,
	function ( $a, $b ) use ( $order ) {
		$at = function ( $c ) use ( $order ) {
			return $order[ $c['deadline']['dates'][0]['season'] ] + $c['deadline']['dates'][0]['day'];
		};
		return $at( $a ) === $at( $b ) ? strcmp( $a['name'], $b['name'] ) : $at( $a ) - $at( $b );
	}
);
if ( $deadlines ) {
	$date_t = function ( $d ) {
		return $d ? ucfirst( $d['season'] ) . ' ' . (int) $d['day'] : '–';
	};
	$ref    = array();
	foreach ( $deadlines as $cid => $c ) {
		$c_url = Stardew_Tools\Entities::url( 'crops', $cid );
		$ref[] = array(
			array( 'html' => $c_url ? '<a href="' . esc_url( $c_url ) . '">' . esc_html( $c['name'] ) . '</a>' : esc_html( $c['name'] ) ),
			$date_t( $c['deadline']['dates'][0] ),
			$date_t( $c['deadline']['dates'][1] ),
			$date_t( $c['deadline']['dates'][2] ),
			$date_t( $c['deadline']['paying'] ),
		);
	}
	stardew_tools_reference_table(
		'last-day-to-plant',
		'Last day to plant each ' . $label . ' crop',
		'Plant on or before this day and you still get one harvest before the crop dies. "To make a profit" is the last day a tile earns back its seed (farming level 0, no fertilizer, sold raw); a dash means no shop sells the seeds every day.',
		'Last planting day for ' . $label . ' crops, soonest first',
		array( 'Crop', 'No fertilizer', 'Speed-Gro', 'Deluxe Speed-Gro', 'To make a profit' ),
		$ref,
		'A date in a later season means the crop keeps growing into that season.'
	);
}
?>

<section class="tool-explain">
	<h2>How this list is made</h2>
	<ul>
		<li>Each crop is planted on day 1 <?php echo 'greenhouse' === $season ? 'in the greenhouse and grown for 112 days' : 'and grown until it dies at the end of its last season'; ?>. Single-harvest crops are replanted the day they are harvested; seeds for every planting are paid.</li>
		<li>Only crops whose seeds are sold every day for gold (Pierre's, JojaMart, the Oasis) are listed. Festival and Traveling Cart seeds are left out<?php echo 'greenhouse' === $season ? '. Ancient Fruit and other crops without a gold seed price are compared on the <a href="' . esc_url( Stardew_Tools\Tools::url( 'ancient-fruit-vs-starfruit' ) ) . '">Ancient Fruit vs Starfruit</a> page' : ''; ?>.</li>
		<li>Crops marked <em>into …</em> also grow in the next season, so their total covers both seasons. Gold per day divides the profit by the days from planting to the last harvest.</li>
		<li>Prices are for selling raw. Kegs and Preserves Jars change the order a lot: see <a href="<?php echo esc_url( Stardew_Tools\Tools::url( 'keg-vs-preserves-jar' ) ); ?>">Keg vs Preserves Jar</a>.</li>
	</ul>
	<?php if ( 'fall' === $season ) : ?>
	<p>Nothing grows outdoors in Winter except Winter Seeds (foraged). For Winter, use the <a href="<?php echo esc_url( Stardew_Tools\Tools::url( 'best-greenhouse-crops' ) ); ?>">greenhouse</a>.</p>
	<?php endif; ?>
</section>
