<?php
// Copia di prova del sito con il tema Blocksy, dentro WordPress Playground.
// Legge le pagine pubbliche da www.excelswissknife.com (sola lettura): il sito vero non viene toccato.
require_once '/wordpress/wp-load.php';
wp_set_current_user( 1 );
kses_remove_filters();
wp_suspend_cache_invalidation( true );

$site = 'https://www.excelswissknife.com';
$home = untrailingslashit( home_url() );

foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
	wp_delete_post( $p->ID, true );
}

// --- Pagine -----------------------------------------------------------------
$errors = array();
$pages  = array();
for ( $n = 1; $n <= 4; $n++ ) {
	$r = wp_remote_get( "$site/wp-json/wp/v2/pages?per_page=50&page=$n&orderby=id&order=asc&_fields=id,slug,parent,title,content,menu_order", array( 'timeout' => 90 ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
		$errors[] = "pagina $n: " . ( is_wp_error( $r ) ? $r->get_error_message() : wp_remote_retrieve_response_code( $r ) );
		break;
	}
	$list  = json_decode( wp_remote_retrieve_body( $r ), true );
	$pages = array_merge( $pages, (array) $list );
	if ( count( (array) $list ) < 50 ) {
		break;
	}
}
foreach ( $pages as $p ) {
	if ( false !== strpos( $p['slug'], 'honey-pot' ) ) {
		continue;
	}
	$html = $p['content']['rendered'];
	$html = preg_replace( '#<script\b.*?</script>#is', '', $html );
	// I collegamenti interni restano nella copia; immagini e file da scaricare restano sul sito vero.
	$html = preg_replace( '#href=(["\'])(?:https?://(?:www\.)?excelswissknife\.com)?/(?!wp-content|downloads|wp-json|/|\?)#i', 'href=$1' . $home . '/', $html );
	wp_insert_post( wp_slash( array(
		'import_id'      => $p['id'],
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'post_name'      => $p['slug'],
		'post_parent'    => $p['parent'],
		'menu_order'     => $p['menu_order'],
		'post_title'     => html_entity_decode( $p['title']['rendered'], ENT_QUOTES, 'UTF-8' ),
		'post_content'   => $html,
		'comment_status' => 'closed',
	) ) );
}

// --- Home: testi veri del sito, impaginati con i blocchi ---------------------
$cats = array(
	'seleziona' => array( 'Seleziona', 'Strumenti per facilitare la selezione di celle, righe, colonne, oggetti' ),
	'testo' => array( 'Testo', "Modifica dei testi contenuti all'interno delle celle" ),
	'numeri' => array( 'Numeri', 'Manipolazione dei dati numerici' ),
	'fogli' => array( 'Fogli', 'Creazione, modifica, cancellazione di fogli di lavoro' ),
	'righe-e-colonne' => array( 'Righe e colonne', 'Selezione, inserimento, cancellazione, spostamento di righe e colonne' ),
	'celle-e-intervalli' => array( 'Celle e intervalli', 'Selezione, modifica e cancellazione di celle e intervalli di celle' ),
	'riempimento' => array( 'Riempimento', 'Riempimento automatico delle celle vuote' ),
	'formattazione' => array( 'Formattazione', 'Modifiche al formato di celle, righe e colonne' ),
	'formule' => array( 'Formule', 'Interventi sulle formule contenute nelle celle' ),
	'importa-esporta' => array( 'Importa/Esporta', 'Importazione di file esterni ed esportazione verso vari formati' ),
	'file-e-cartelle' => array( 'File e cartelle', 'Operazioni su file e cartelle del disco fisso' ),
	'collegamenti' => array( 'Collegamenti', 'Gestione dei collegamenti ipertestuali e verso file esterni' ),
	'power-query' => array( 'Power Query', 'Strumenti per velocizzare e interagire con Power Query' ),
	'tabelle-pivot' => array( 'Tabelle pivot / DAX', 'Gestione delle tabelle pivot' ),
);
$grid = '';
foreach ( $cats as $slug => $c ) {
	$grid .= "<a href=\"$home/help/$slug/\"><strong>{$c[0]}</strong><span>{$c[1]}</span></a>";
}
$up      = "$site/wp-content/uploads/2026/01";
$home_id = wp_insert_post( wp_slash( array(
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_title'   => 'Home',
	'post_name'    => 'home',
	'post_content' => <<<HTML
<!-- wp:html --><div class="esk-hero alignfull"><div class="esk-in"><div><h1>Excel Swiss Knife: più potenza a Excel</h1>
<p>Un componente aggiuntivo gratuito per Microsoft Excel che mette a disposizione decine di strumenti pronti all’uso per pulire, trasformare e riorganizzare i dati in pochi clic.</p>
<p class="esk-act"><a class="esk-b" href="$home/download/">Scarica la 26.1.0</a><a class="esk-b esk-g" href="$home/help/">Guarda gli strumenti</a></p>
<p class="esk-note">Excel 2010 e versioni successive, 32 e 64 bit. Open source, licenza GPL v3.0.</p></div>
<img class="esk-ico" src="ESK_ICON" alt=""></div></div>
<p class="esk-bar"><a href="$home/screenshot/"><img src="$up/ToolBar2026.png" alt="La barra degli strumenti di Excel Swiss Knife"></a></p>
<div class="esk-two"><div><h2>Pensato per chi usa Excel sul serio</h2><p>Operazioni che richiederebbero formule complesse, macro personalizzate o lunghi passaggi manuali diventano immediate, ripetibili e molto più rapide.</p>
<p>Le funzioni incluse nascono da anni di lavoro reale su basi dati complesse e dal continuo ripetersi delle stesse operazioni noiose in Excel.</p></div>
<ul><li>pulire e normalizzare tabelle “sporche”</li><li>dividere testi in colonne con criteri avanzati</li><li>importare e combinare dati da più fogli o file</li><li>rinominare centinaia di file partendo da una tabella Excel</li><li>copiare intervalli come CSV, Markdown o JSON</li></ul></div>
<h2>Prima e dopo</h2><div class="esk-two esk-ba"><figure><img src="$up/trasforma_before.png" alt=""><figcaption>Prima: dati disordinati</figcaption></figure><figure><img src="$up/trasforma_after.png" alt=""><figcaption>Dopo: dati puliti e coerenti</figcaption></figure></div>
<h2>Strumenti per categoria</h2><div class="esk-cats">$grid</div><!-- /wp:html -->
HTML
) ) );
global $wpdb;
$icon = 'data:image/svg+xml;base64,' . base64_encode( file_get_contents( '/tmp/icona.svg' ) );
$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_content = REPLACE(post_content,'ESK_ICON',%s) WHERE ID = %d", $icon, $home_id ) );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_option( 'blogname', 'Excel Swiss Knife' );
update_option( 'blogdescription', '' );
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
$wp_rewrite->flush_rules();

// --- Menu -------------------------------------------------------------------
function esk_menu( $name, $items ) {
	wp_delete_nav_menu( $name );
	$m = wp_create_nav_menu( $name );
	foreach ( $items as $i ) {
		if ( ! get_post( $i[1] ) ) {
			continue;
		}
		$parent = wp_update_nav_menu_item( $m, 0, array( 'menu-item-title' => $i[0], 'menu-item-object' => 'page', 'menu-item-object-id' => $i[1], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		foreach ( isset( $i[2] ) ? $i[2] : array() as $s ) {
			if ( ! get_post( $s[1] ) ) {
				continue;
			}
			wp_update_nav_menu_item( $m, 0, array( 'menu-item-title' => $s[0], 'menu-item-object' => 'page', 'menu-item-object-id' => $s[1], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent ) );
		}
	}
	return $m;
}
$main = esk_menu( 'Navigazione', array(
	array( 'Home', $home_id ),
	array( 'Download', 19, array( array( 'Ultima release', 19 ), array( 'Changelog', 108 ), array( 'Release precedenti', 396 ), array( 'Confronto tra le versioni', 767 ) ) ),
	array( 'Screenshot', 3922 ),
	array( 'Strumenti', 274 ),
	array( 'Docs / FAQ', 140, array( array( 'Installazione', 329 ), array( 'FAQ', 140 ) ) ),
	array( 'Contatti', 6, array( array( 'Assistenza', 6 ), array( 'Guestbook', 1117 ), array( 'L’autore', 3174 ), array( 'Offri un caffè!', 1172 ) ) ),
) );
$tools = array();
foreach ( $cats as $slug => $c ) {
	$pg = get_page_by_path( "help/$slug" );
	if ( $pg ) {
		$tools[] = array( $c[0], $pg->ID );
	}
}
$side = esk_menu( 'Strumenti', $tools );

// --- Colonna laterale -------------------------------------------------------
update_option( 'widget_nav_menu', array( 2 => array( 'title' => 'Strumenti', 'nav_menu' => $side ), '_multiwidget' => 1 ) );
update_option( 'widget_custom_html', array( 2 => array( 'title' => 'Ultima release', 'content' => "<a href=\"$home/download/\">Stable - <strong>26.1.0</strong> (31/01/2026)</a>" ), '_multiwidget' => 1 ) );
update_option( 'sidebars_widgets', array( 'sidebar-1' => array( 'nav_menu-2', 'custom_html-2' ), 'array_version' => 3 ) );

// --- Blocksy: colori dell'icona, colonna laterale a sinistra nelle pagine -------
$pal = array( '#0f6b4b', '#0b5239', '#3d4a45', '#12291f', '#dfe8e3', '#f5f9f6', '#fafcfb', '#ffffff' );
$cp  = array();
foreach ( $pal as $i => $c ) {
	$cp[ 'color' . ( $i + 1 ) ] = array( 'color' => $c );
}
set_theme_mod( 'colorPalette', $cp );
set_theme_mod( 'single_page_structure', 'type-2' );
update_post_meta( $home_id, 'blocksy_post_meta_options', array( 'page_structure_type' => 'type-4', 'has_hero_section' => 'disabled', 'vertical_spacing_source' => 'custom', 'content_area_spacing' => 'none' ) );
set_theme_mod( 'nav_menu_locations', array_fill_keys( array_keys( get_registered_nav_menus() ), $main ) );
wp_update_custom_css_post( str_replace( array( 'ESK_ICON', 'ESK_HOME' ), array( $icon, $home ), file_get_contents( '/tmp/stile.css' ) ) );

// Testata: pulsante Download accanto al menu, testata fissa allo scorrimento.
if ( function_exists( 'blocksy_manager' ) ) {
	$h   = blocksy_manager()->header_builder->get_default_value();
	$sec = &$h['sections'][0];
	$sec['items'][]  = array( 'id' => 'button', 'values' => array( 'header_button_text' => 'Download', 'header_button_link' => $home . '/download/' ) );
	$sec['settings'] = array( 'has_sticky_header' => 'yes' );
	foreach ( $sec['desktop'] as &$row ) {
		foreach ( $row['placements'] as &$pl ) {
			if ( in_array( 'menu', $pl['items'], true ) ) {
				$pl['items'] = array( 'menu', 'search', 'button' );
			}
		}
	}
	unset( $row, $pl, $sec );
	set_theme_mod( 'header_placements', $h );
}

if ( $errors ) {
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_content = CONCAT(%s, post_content) WHERE ID = %d", '<p style="background:#fde8e8;padding:16px">Le pagine del sito non sono state lette: ' . esc_html( implode( '; ', $errors ) ) . '</p>', $home_id ) );
}

file_put_contents( '/tmp/esk-setup.json', wp_json_encode( array( 'errors' => $errors, 'pages' => count( $pages ), 'home' => $home_id, 'main' => $main, 'side' => $side ) ) );
