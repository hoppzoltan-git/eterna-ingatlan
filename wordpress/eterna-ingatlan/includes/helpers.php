<?php
/**
 * Mezők, választólisták és formázó segédfüggvények.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Az ingatlan bejegyzéstípus neve. */
const ETERNA_PT = 'ingatlan';

/**
 * Választólisták. Minden elem: kulcs => [magyar, angol].
 */
function eterna_options( $list ) {
	static $o = null;
	if ( null === $o ) {
		$o = array(
			'ugylet'    => array(
				'elado' => array( 'Eladó', 'For sale' ),
				'kiado' => array( 'Kiadó', 'For rent' ),
			),
			'tipus'     => array(
				'lakas'         => array( 'Lakás', 'Apartment' ),
				'haz'           => array( 'Családi ház', 'House' ),
				'ikerhaz'       => array( 'Ikerház', 'Semi-detached house' ),
				'sorhaz'        => array( 'Sorház', 'Terraced house' ),
				'telek'         => array( 'Telek', 'Plot' ),
				'garazs'        => array( 'Garázs', 'Garage' ),
				'iroda'         => array( 'Iroda', 'Office' ),
				'uzlet'         => array( 'Üzlethelyiség', 'Commercial unit' ),
				'nyaralo'       => array( 'Nyaraló', 'Holiday home' ),
				'mezogazdasagi' => array( 'Mezőgazdasági terület', 'Agricultural land' ),
				'ipari'         => array( 'Ipari ingatlan', 'Industrial property' ),
			),
			'statusz'   => array(
				'aktiv'   => array( 'Aktív', 'Available' ),
				'foglalt' => array( 'Foglalt', 'Reserved' ),
				'eladva'  => array( 'Eladva', 'Sold' ),
				'kiadva'  => array( 'Kiadva', 'Rented' ),
			),
			'megye'     => array(
				'budapest'      => array( 'Budapest', 'Budapest' ),
				'baranya'       => array( 'Baranya', 'Baranya' ),
				'bacs'          => array( 'Bács-Kiskun', 'Bács-Kiskun' ),
				'bekes'         => array( 'Békés', 'Békés' ),
				'borsod'        => array( 'Borsod-Abaúj-Zemplén', 'Borsod-Abaúj-Zemplén' ),
				'csongrad'      => array( 'Csongrád-Csanád', 'Csongrád-Csanád' ),
				'fejer'         => array( 'Fejér', 'Fejér' ),
				'gyor'          => array( 'Győr-Moson-Sopron', 'Győr-Moson-Sopron' ),
				'hajdu'         => array( 'Hajdú-Bihar', 'Hajdú-Bihar' ),
				'heves'         => array( 'Heves', 'Heves' ),
				'jasz'          => array( 'Jász-Nagykun-Szolnok', 'Jász-Nagykun-Szolnok' ),
				'komarom'       => array( 'Komárom-Esztergom', 'Komárom-Esztergom' ),
				'nograd'        => array( 'Nógrád', 'Nógrád' ),
				'pest'          => array( 'Pest', 'Pest' ),
				'somogy'        => array( 'Somogy', 'Somogy' ),
				'szabolcs'      => array( 'Szabolcs-Szatmár-Bereg', 'Szabolcs-Szatmár-Bereg' ),
				'tolna'         => array( 'Tolna', 'Tolna' ),
				'vas'           => array( 'Vas', 'Vas' ),
				'veszprem'      => array( 'Veszprém', 'Veszprém' ),
				'zala'          => array( 'Zala', 'Zala' ),
			),
			'kerulet'   => array(),
			'allapot'   => array(
				'uj'          => array( 'Új építésű', 'New build' ),
				'ujszeru'     => array( 'Újszerű', 'As new' ),
				'felujitott'  => array( 'Felújított', 'Renovated' ),
				'jo'          => array( 'Jó állapotú', 'Good condition' ),
				'kozepes'     => array( 'Közepes állapotú', 'Average condition' ),
				'felujitando' => array( 'Felújítandó', 'Needs renovation' ),
				'bontando'    => array( 'Bontandó', 'To be demolished' ),
			),
			'futes'     => array(
				'gazkazan'   => array( 'Gázkazán / cirkó', 'Gas boiler' ),
				'konvektor'  => array( 'Gázkonvektor', 'Gas convector' ),
				'tavfutes'   => array( 'Távfűtés', 'District heating' ),
				'hoszivattyu' => array( 'Hőszivattyú', 'Heat pump' ),
				'padlo'      => array( 'Padlófűtés', 'Underfloor heating' ),
				'elektromos' => array( 'Elektromos', 'Electric' ),
				'vegyes'     => array( 'Vegyes tüzelés', 'Solid fuel' ),
				'egyeb'      => array( 'Egyéb', 'Other' ),
				'nincs'      => array( 'Nincs fűtés', 'No heating' ),
			),
			'emelet'    => array(
				'szuteren'  => array( 'Szuterén', 'Basement' ),
				'foldszint' => array( 'Földszint', 'Ground floor' ),
				'felemelet' => array( 'Félemelet', 'Mezzanine' ),
			),
			'parkolas'  => array(
				'nincs'       => array( 'Nincs', 'None' ),
				'utcai'       => array( 'Utcai parkolás', 'On-street parking' ),
				'udvari'      => array( 'Udvari beálló', 'Parking space in yard' ),
				'garazs'      => array( 'Garázs', 'Garage' ),
				'teremgarazs' => array( 'Teremgarázs', 'Underground garage' ),
			),
			'energia'   => array(
				'AA++' => array( 'AA++', 'AA++' ),
				'AA+'  => array( 'AA+', 'AA+' ),
				'AA'   => array( 'AA', 'AA' ),
				'BB'   => array( 'BB', 'BB' ),
				'CC'   => array( 'CC', 'CC' ),
				'DD'   => array( 'DD', 'DD' ),
				'EE'   => array( 'EE', 'EE' ),
				'FF'   => array( 'FF', 'FF' ),
				'GG'   => array( 'GG', 'GG' ),
				'HH'   => array( 'HH', 'HH' ),
				'JJ'   => array( 'JJ', 'JJ' ),
			),
		);
		$roman = array( 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI', 'XVII', 'XVIII', 'XIX', 'XX', 'XXI', 'XXII', 'XXIII' );
		foreach ( $roman as $r ) {
			$o['kerulet'][ $r ] = array( $r . '. kerület', 'District ' . $r );
		}
		for ( $i = 1; $i <= 10; $i++ ) {
			$o['emelet'][ (string) $i ] = array( $i . '. emelet', 'Floor ' . $i );
		}
		$o['emelet']['10plus'] = array( '10. emelet felett', 'Above floor 10' );
		$o = apply_filters( 'eterna_options', $o );
	}
	return isset( $o[ $list ] ) ? $o[ $list ] : array();
}

/** Egy választólista elemének felirata az aktuális nyelven. */
function eterna_option_label( $list, $key ) {
	$opts = eterna_options( $list );
	if ( ! isset( $opts[ $key ] ) ) {
		return '';
	}
	return 'en' === eterna_lang() ? $opts[ $key ][1] : $opts[ $key ][0];
}

/**
 * Az ingatlan összes mezője. A sorrend egyben a szerkesztőfelület sorrendje.
 * type: select | number | text | checkbox | year
 */
function eterna_fields() {
	$f = array(
		// Alapadatok.
		'ugylet'      => array( 'group' => 'alap', 'type' => 'select', 'label' => 'Eladó vagy kiadó?', 'front' => 'Hirdetés típusa', 'en' => 'Listing type', 'required' => true ),
		'tipus'       => array( 'group' => 'alap', 'type' => 'select', 'label' => 'Ingatlan típusa', 'en' => 'Property type', 'required' => true ),
		'ar'          => array( 'group' => 'alap', 'type' => 'number', 'label' => 'Ár (Ft)', 'en' => 'Price (HUF)', 'help' => 'Csak számot írj, szóköz és „Ft” nélkül. Kiadó ingatlannál a havi bérleti díjat. Példa: 45900000', 'required' => true ),
		'statusz'     => array( 'group' => 'alap', 'type' => 'select', 'label' => 'Állapot a hirdetésben', 'en' => 'Status', 'help' => 'Ha eladtad vagy kiadtad, állítsd át – a kereső ezután már nem mutatja.', 'default' => 'aktiv' ),
		'kiemelt'     => array( 'group' => 'alap', 'type' => 'checkbox', 'label' => 'Kiemelt ingatlan', 'en' => 'Featured', 'help' => 'A kiemelt ingatlanok a főoldalon is megjelennek.' ),
		'csok'        => array( 'group' => 'alap', 'type' => 'checkbox', 'label' => 'CSOK Plusz / Otthon Start igényelhető', 'en' => 'Eligible for state housing subsidy' ),
		// Elhelyezkedés.
		'megye'       => array( 'group' => 'hely', 'type' => 'select', 'label' => 'Megye', 'en' => 'County', 'required' => true ),
		'telepules'   => array( 'group' => 'hely', 'type' => 'text', 'label' => 'Település', 'en' => 'Town', 'help' => 'Pl. Pécs. Kezdd el írni, és a korábban használt településeket felajánlja.', 'required' => true ),
		'kerulet'     => array( 'group' => 'hely', 'type' => 'select', 'label' => 'Kerület (csak Budapest)', 'en' => 'District' ),
		'cim'         => array( 'group' => 'hely', 'type' => 'text', 'label' => 'Utca, házszám', 'en' => 'Street address', 'help' => 'Ez alapján tudod a térképen megkeresni az ingatlant.' ),
		'cim_lathato' => array( 'group' => 'hely', 'type' => 'checkbox', 'label' => 'A pontos cím megjelenhet a weboldalon', 'en' => 'Show exact address' ),
		'lat'         => array( 'group' => 'hely', 'type' => 'hidden', 'label' => 'Szélesség', 'en' => 'Latitude' ),
		'lng'         => array( 'group' => 'hely', 'type' => 'hidden', 'label' => 'Hosszúság', 'en' => 'Longitude' ),
		// Jellemzők.
		'alapterulet' => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Alapterület (m²)', 'en' => 'Floor area (m²)', 'unit' => 'm²' ),
		'telek'       => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Telekterület (m²)', 'en' => 'Plot size (m²)', 'unit' => 'm²' ),
		'szobak'      => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Szobák száma', 'en' => 'Rooms' ),
		'felszobak'   => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Félszobák száma', 'en' => 'Half rooms' ),
		'furdo'       => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Fürdőszobák száma', 'en' => 'Bathrooms' ),
		'emelet'      => array( 'group' => 'jell', 'type' => 'select', 'label' => 'Emelet', 'en' => 'Floor' ),
		'epites_eve'  => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Építés éve', 'en' => 'Year built' ),
		'allapot'     => array( 'group' => 'jell', 'type' => 'select', 'label' => 'Az ingatlan állapota', 'front' => 'Állapot', 'en' => 'Condition' ),
		'futes'       => array( 'group' => 'jell', 'type' => 'select', 'label' => 'Fűtés', 'en' => 'Heating' ),
		'parkolas'    => array( 'group' => 'jell', 'type' => 'select', 'label' => 'Parkolás', 'en' => 'Parking' ),
		'energia'     => array( 'group' => 'jell', 'type' => 'select', 'label' => 'Energetikai besorolás', 'en' => 'Energy rating' ),
		'erkely'      => array( 'group' => 'jell', 'type' => 'number', 'label' => 'Erkély / terasz (m²)', 'en' => 'Balcony / terrace (m²)', 'unit' => 'm²' ),
		'lift'        => array( 'group' => 'jell', 'type' => 'checkbox', 'label' => 'Van lift', 'en' => 'Lift' ),
		'butorozott'  => array( 'group' => 'jell', 'type' => 'checkbox', 'label' => 'Bútorozott', 'en' => 'Furnished' ),
		'klima'       => array( 'group' => 'jell', 'type' => 'checkbox', 'label' => 'Légkondicionált', 'en' => 'Air conditioning' ),
		'kert'        => array( 'group' => 'jell', 'type' => 'checkbox', 'label' => 'Kertkapcsolatos / saját kert', 'en' => 'Garden' ),
		'akadalymentes' => array( 'group' => 'jell', 'type' => 'checkbox', 'label' => 'Akadálymentes', 'en' => 'Wheelchair accessible' ),
		// Angol nyelvű változat.
		'cim_en'      => array( 'group' => 'angol', 'type' => 'text', 'label' => 'Hirdetés címe angolul', 'en' => 'Title in English', 'help' => 'Nem kötelező. Ha üres, az angol oldalon a magyar cím jelenik meg.' ),
		'leiras_en'   => array( 'group' => 'angol', 'type' => 'textarea', 'label' => 'Leírás angolul', 'en' => 'Description in English', 'help' => 'Nem kötelező. Ha üres, az angol oldalon a magyar leírás jelenik meg.' ),
	);
	return apply_filters( 'eterna_fields', $f );
}

/** Mezőcsoportok neve a szerkesztőfelületen. */
function eterna_field_groups() {
	return array(
		'alap'  => '1. Alapadatok',
		'hely'  => '2. Hol található?',
		'jell'  => '3. Jellemzők',
		'angol' => '4. Angol nyelvű szöveg (nem kötelező)',
	);
}

/** Egy ingatlan mezőjének értéke. */
function eterna_get( $post_id, $key ) {
	return get_post_meta( $post_id, '_et_' . $key, true );
}

/** Ár formázása: 45 900 000 Ft, kiadónál Ft/hó. */
function eterna_format_price( $post_id ) {
	$ar = (float) eterna_get( $post_id, 'ar' );
	if ( $ar <= 0 ) {
		return eterna_t( 'Ár megegyezés szerint', 'Price on request' );
	}
	$kiado = 'kiado' === eterna_get( $post_id, 'ugylet' );
	if ( ! $kiado && $ar >= 1000000 ) {
		$m = $ar / 1000000;
		$num = number_format( $m, ( floor( $m ) == $m ) ? 0 : 1, ',', ' ' );
		return 'en' === eterna_lang() ? $num . ' M HUF' : $num . ' M Ft';
	}
	$num = number_format( $ar, 0, ',', ' ' );
	if ( $kiado ) {
		return $num . ( 'en' === eterna_lang() ? ' HUF / month' : ' Ft/hó' );
	}
	return $num . ( 'en' === eterna_lang() ? ' HUF' : ' Ft' );
}

/** Számok formázása (pl. 1 250). */
function eterna_num( $n ) {
	return number_format( (float) $n, 0, ',', ' ' );
}

/** Helyszín egy sorban: „Pécs, Baranya” vagy „Budapest, XIII. kerület”. */
function eterna_location( $post_id, $with_street = false ) {
	$parts = array();
	if ( $with_street && eterna_get( $post_id, 'cim_lathato' ) && eterna_get( $post_id, 'cim' ) ) {
		$parts[] = eterna_get( $post_id, 'cim' );
	}
	$telepules = eterna_get( $post_id, 'telepules' );
	if ( $telepules ) {
		$parts[] = $telepules;
	}
	$kerulet = eterna_get( $post_id, 'kerulet' );
	if ( $kerulet ) {
		$parts[] = eterna_option_label( 'kerulet', $kerulet );
	} elseif ( eterna_get( $post_id, 'megye' ) && 'budapest' !== eterna_get( $post_id, 'megye' ) ) {
		$parts[] = eterna_option_label( 'megye', eterna_get( $post_id, 'megye' ) ) . ( 'en' === eterna_lang() ? ' County' : ' megye' );
	}
	return implode( ', ', $parts );
}

/** Referenciaszám, pl. ET-0123. */
function eterna_ref( $post_id ) {
	return 'ET-' . str_pad( (string) $post_id, 4, '0', STR_PAD_LEFT );
}

/** Galéria képeinek azonosítói (sorrendben). */
function eterna_gallery_ids( $post_id ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) eterna_get( $post_id, 'galeria' ) ) ) );
	if ( ! $ids && has_post_thumbnail( $post_id ) ) {
		$ids = array( get_post_thumbnail_id( $post_id ) );
	}
	return array_values( $ids );
}

/** Ingatlan címe az aktuális nyelven. */
function eterna_title( $post_id ) {
	if ( 'en' === eterna_lang() ) {
		$en = eterna_get( $post_id, 'cim_en' );
		if ( $en ) {
			return $en;
		}
	}
	return get_the_title( $post_id );
}

/** Korábban használt települések (az automatikus kiegészítéshez és a keresőhöz). */
function eterna_used_towns() {
	global $wpdb;
	$cache = wp_cache_get( 'eterna_towns' );
	if ( false !== $cache ) {
		return $cache;
	}
	$towns = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = %s AND pm.meta_value <> '' AND p.post_type = %s AND p.post_status = 'publish'
			 ORDER BY pm.meta_value ASC",
			'_et_telepules',
			ETERNA_PT
		)
	);
	wp_cache_set( 'eterna_towns', $towns );
	return $towns;
}
