<?php
/**
 * Panoul „Tech Store” din admin: setări pe taburi, resetare, backup,
 * export/import, status sistem și instrumente de depanare.
 *
 * @package techstore
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Meniu și resurse
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'techstore_admin_menu' );
/**
 * Meniul principal „Tech Store”.
 */
function techstore_admin_menu() {
	add_menu_page(
		__( 'Tech Store', 'techstore' ),
		__( 'Tech Store', 'techstore' ),
		'manage_options',
		'techstore',
		'techstore_settings_page',
		'dashicons-admin-generic',
		59
	);
	add_submenu_page( 'techstore', __( 'Setări temă', 'techstore' ), __( 'Setări', 'techstore' ), 'manage_options', 'techstore', 'techstore_settings_page' );
}

add_action( 'admin_menu', 'techstore_admin_menu_items', 99 );
/**
 * Meniul din stânga: fiecare filă de setări apare ca element de sine stătător sub „Tech Store”
 * (nu doar ca tab în interiorul paginii), ca să ajungeți la ea dintr-un clic.
 * Ordinea: Produse, Calculator preț, Conexiune inventar, apoi setările pe file, apoi instrumentele.
 */
function techstore_admin_menu_items() {
	global $submenu;
	if ( empty( $submenu['techstore'] ) ) {
		return;
	}
	$existing = array();
	foreach ( $submenu['techstore'] as $item ) {
		$existing[ $item[2] ] = $item;
	}
	$ordered = array();
	foreach ( array( 'techstore-products', 'techstore-calculator', 'techstore-inventory' ) as $slug ) {
		if ( isset( $existing[ $slug ] ) ) {
			$ordered[] = $existing[ $slug ];
			unset( $existing[ $slug ] );
		}
	}
	// Fila implicită „Setări” (slug „techstore”) e înlocuită de câte un element pe fiecare filă.
	unset( $existing['techstore'] );
	foreach ( techstore_settings_tabs() as $key => $tab ) {
		$ordered[] = array( $tab['title'], 'manage_options', 'admin.php?page=techstore&tab=' . $key, $tab['title'] );
	}
	$ordered[] = array( __( 'Instrumente și status', 'techstore' ), 'manage_options', 'admin.php?page=techstore&tab=tools', __( 'Instrumente și status', 'techstore' ) );
	foreach ( $existing as $item ) {
		$ordered[] = $item; // ex. Configurare inițială.
	}
	$submenu['techstore'] = $ordered; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
}

add_filter( 'submenu_file', 'techstore_admin_submenu_current', 10, 2 );
/**
 * Evidențiază în meniu fila deschisă acum.
 *
 * @param string|null $submenu_file Elementul curent.
 * @param string      $parent_file  Părintele.
 * @return string|null
 */
function techstore_admin_submenu_current( $submenu_file, $parent_file ) {
	unset( $parent_file );
	if ( isset( $_GET['page'] ) && 'techstore' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return 'admin.php?page=techstore&tab=' . techstore_admin_current_tab();
	}
	return $submenu_file;
}

add_action( 'admin_enqueue_scripts', 'techstore_admin_assets' );
/**
 * CSS și JS doar pe paginile temei.
 *
 * @param string $hook Pagina curentă.
 */
function techstore_admin_assets( $hook ) {
	$screen        = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$is_product_ls = $screen && 'edit-product' === $screen->id; // coloana „Marjă” din lista de produse.
	if ( false === strpos( (string) $hook, 'techstore' ) && ! $is_product_ls ) {
		return;
	}
	if ( $is_product_ls ) {
		wp_enqueue_style( 'techstore-admin', TECHSTORE_URI . '/assets/css/admin.css', array(), TECHSTORE_VERSION );
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'techstore-admin', TECHSTORE_URI . '/assets/css/admin.css', array(), TECHSTORE_VERSION );
	wp_enqueue_script( 'techstore-admin', TECHSTORE_URI . '/assets/js/admin.js', array( 'wp-color-picker' ), TECHSTORE_VERSION, true );
}

add_action( 'admin_notices', 'techstore_safe_mode_notice' );
/**
 * Avertisment global când Modul sigur e pornit.
 */
function techstore_safe_mode_notice() {
	if ( ! techstore_opt( 'safe_mode' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
		esc_html__( 'Tech Store: Mod sigur activ.', 'techstore' ),
		esc_html__( 'Stilurile și funcțiile temei copil sunt oprite; site-ul arată ca Blocksy simplu.', 'techstore' ),
		esc_url( admin_url( 'admin.php?page=techstore&tab=modules' ) ),
		esc_html__( 'Dezactivează Modul sigur', 'techstore' )
	);
}

/* -------------------------------------------------------------------------
 * Mesaje după acțiuni
 * ---------------------------------------------------------------------- */

/**
 * Redirecționează înapoi în panou cu un mesaj.
 *
 * @param string $tab  Tabul.
 * @param string $msg  Codul mesajului.
 * @param string $text Text liber (opțional, pentru erori).
 */
function techstore_admin_redirect( $tab, $msg, $text = '' ) {
	if ( $text ) {
		set_transient( 'techstore_admin_msg_' . get_current_user_id(), $text, 120 );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'techstore', 'tab' => $tab, 'ts_msg' => $msg ), admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Afișează mesajul primit prin URL.
 */
function techstore_admin_message() {
	$msg = isset( $_GET['ts_msg'] ) ? sanitize_key( wp_unslash( $_GET['ts_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! $msg ) {
		return;
	}
	$messages = array(
		'saved'     => array( 'success', __( 'Setările au fost salvate.', 'techstore' ) ),
		'reset_tab' => array( 'success', __( 'Tabul a fost resetat la valorile implicite. Dacă v-ați răzgândit, folosiți „Restaurează” din Instrumente.', 'techstore' ) ),
		'reset_all' => array( 'success', __( 'Toate setările au fost resetate la valorile implicite. Copia de dinainte e în Instrumente → Restaurează.', 'techstore' ) ),
		'restored'  => array( 'success', __( 'Setările de dinainte de ultimul reset/import au fost restaurate.', 'techstore' ) ),
		'no_backup' => array( 'error', __( 'Nu există nicio copie de restaurat.', 'techstore' ) ),
		'imported'  => array( 'success', __( 'Setările au fost importate. Copia de dinainte e în Instrumente → Restaurează.', 'techstore' ) ),
		'romania'   => array( 'success', __( 'Moneda a fost setată la valorile pentru România: lei, 1.299,00 lei.', 'techstore' ) ),
		'fx_ok'     => array( 'success', __( 'Cursul BNR a fost actualizat.', 'techstore' ) ),
		'cache'     => array( 'success', __( 'Cache-ul temei, cache-ul LiteSpeed și regulile de link-uri au fost regenerate.', 'techstore' ) ),
		'langs_ok'  => array( 'success', __( 'Pachetele de limbă (română, maghiară) sunt instalate. Goliți cache-ul LiteSpeed.', 'techstore' ) ),
		'langs_fail' => array( 'error', __( 'Pachetele de limbă nu au putut fi descărcate (serverul nu ajunge la WordPress.org sau directorul wp-content/languages nu e scriibil). Traducerile de rezervă ale temei rămân active.', 'techstore' ) ),
		'error'     => array( 'error', __( 'A apărut o eroare.', 'techstore' ) ),
	);
	$messages = apply_filters( 'techstore_admin_messages', $messages );
	$custom   = get_transient( 'techstore_admin_msg_' . get_current_user_id() );
	delete_transient( 'techstore_admin_msg_' . get_current_user_id() );

	list( $type, $text ) = $messages[ $msg ] ?? $messages['error'];
	if ( $custom ) {
		$text = $custom;
	}
	printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $text ) );
}

/* -------------------------------------------------------------------------
 * Pagina
 * ---------------------------------------------------------------------- */

/**
 * Tabul curent.
 *
 * @return string
 */
function techstore_admin_current_tab() {
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification
	$tabs = array_keys( techstore_settings_tabs() );
	$tabs[] = 'tools';
	return in_array( $tab, $tabs, true ) ? $tab : 'general';
}

/**
 * Randează panoul.
 */
function techstore_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$current = techstore_admin_current_tab();
	$tabs    = techstore_settings_tabs();
	?>
	<div class="wrap ts-admin">
		<h1 class="ts-admin__title"><?php esc_html_e( 'Tech Store', 'techstore' ); ?> <span class="ts-admin__ver">v<?php echo esc_html( TECHSTORE_VERSION ); ?></span></h1>
		<?php techstore_admin_message(); ?>

		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $key => $tab ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=techstore&tab=' . $key ) ); ?>" class="nav-tab <?php echo $current === $key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $tab['title'] ); ?></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=techstore&tab=tools' ) ); ?>" class="nav-tab <?php echo 'tools' === $current ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Instrumente și status', 'techstore' ); ?></a>
		</nav>

		<?php
		if ( 'tools' === $current ) {
			techstore_render_tools_tab();
		} else {
			techstore_render_settings_tab( $current );
		}
		?>
	</div>
	<?php
}

/**
 * Un tab de setări.
 *
 * @param string $tab Tab.
 */
function techstore_render_settings_tab( $tab ) {
	$tabs     = techstore_settings_tabs();
	$settings = techstore_settings();
	$woo      = techstore_woo_active();
	?>
	<p class="ts-admin__intro"><?php echo esc_html( $tabs[ $tab ]['intro'] ); ?></p>

	<?php if ( 'currency' === $tab ) : ?>
		<?php techstore_render_currency_status(); ?>
	<?php endif; ?>

	<?php if ( 'seo' === $tab && function_exists( 'techstore_seo_render_panel' ) ) : ?>
		<?php techstore_seo_render_panel(); ?>
		<h2><?php esc_html_e( 'Ce face tema pentru SEO (măsuri automate)', 'techstore' ); ?></h2>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-admin__card">
		<input type="hidden" name="action" value="techstore_settings">
		<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
		<?php wp_nonce_field( 'techstore_settings' ); ?>

		<table class="form-table" role="presentation"><tbody>
			<?php
			foreach ( techstore_settings_fields() as $key => $field ) {
				if ( $field['tab'] !== $tab ) {
					continue;
				}
				techstore_render_field( $key, $field, $settings[ $key ], $woo );
			}
			?>
		</tbody></table>

		<p class="submit ts-admin__actions">
			<button type="submit" name="ts_do" value="save" class="button button-primary button-large"><?php esc_html_e( 'Salvează', 'techstore' ); ?></button>
			<button type="submit" name="ts_do" value="reset_tab" class="button button-large ts-admin__reset" data-confirm="<?php esc_attr_e( 'Resetați acest tab la valorile implicite? Copia actuală se păstrează și poate fi restaurată din Instrumente.', 'techstore' ); ?>"><?php esc_html_e( 'Resetează acest tab', 'techstore' ); ?></button>
		</p>
	</form>
	<?php
}

/**
 * Un câmp.
 *
 * @param string $key   Cheia.
 * @param array  $field Definiția.
 * @param mixed  $value Valoarea curentă.
 * @param bool   $woo   WooCommerce activ.
 */
function techstore_render_field( $key, $field, $value, $woo ) {
	$name     = 'ts[' . $key . ']';
	$id       = 'ts-' . $key;
	$disabled = ! empty( $field['woo'] ) && ! $woo;
	$class    = ! empty( $field['danger'] ) ? 'ts-admin__row--danger' : '';
	?>
	<tr class="<?php echo esc_attr( $class ); ?>">
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
		<td>
			<?php
			switch ( $field['type'] ) {
				case 'checkbox':
					printf(
						'<label class="ts-switch"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s><span class="ts-switch__ui" aria-hidden="true"></span><span class="ts-switch__text">%4$s</span></label>',
						esc_attr( $id ),
						esc_attr( $name ),
						checked( (bool) $value, true, false ),
						esc_html( $value ? __( 'Activ', 'techstore' ) : __( 'Oprit', 'techstore' ) )
					);
					break;

				case 'select':
					printf( '<select id="%s" name="%s" %s>', esc_attr( $id ), esc_attr( $name ), disabled( $disabled, true, false ) );
					foreach ( $field['options'] as $opt_value => $opt_label ) {
						printf( '<option value="%s" %s>%s</option>', esc_attr( (string) $opt_value ), selected( (string) $value, (string) $opt_value, false ), esc_html( $opt_label ) );
					}
					echo '</select>';
					break;

				case 'color':
					printf( '<input type="text" class="ts-color" id="%s" name="%s" value="%s" data-default-color="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( (string) $field['default'] ) );
					break;

				case 'textarea':
					printf(
						'<textarea class="large-text code" rows="8" id="%s" name="%s" placeholder="%s" %s>%s</textarea>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( "Exemplu:\nCerere ofertă => Árajánlatkérés" ),
						disabled( $disabled, true, false ),
						esc_textarea( (string) $value )
					);
					break;

				case 'number':
					printf(
						'<input type="number" class="small-text" id="%s" name="%s" value="%s" min="%s" max="%s" %s>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( (string) $value ),
						esc_attr( (string) ( $field['min'] ?? '' ) ),
						esc_attr( (string) ( $field['max'] ?? '' ) ),
						disabled( $disabled, true, false )
					);
					break;

				default:
					$size = ( $field['size'] ?? '' ) === 'small' ? 'small-text' : 'regular-text';
					printf(
						'<input type="%s" class="%s" id="%s" name="%s" value="%s" placeholder="%s" %s>',
						'email' === $field['type'] ? 'email' : 'text',
						esc_attr( $size ),
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( (string) $value ),
						esc_attr( (string) ( $field['placeholder'] ?? '' ) ),
						disabled( $disabled, true, false )
					);
			}

			$desc = $field['desc'] ?? '';
			if ( $disabled ) {
				$desc = __( 'Necesită WooCommerce activ.', 'techstore' );
			} elseif ( ! empty( $field['woo'] ) ) {
				$desc = trim( $desc . ' ' . __( '(sincronizat cu WooCommerce)', 'techstore' ) );
			}
			printf(
				'<p class="description">%s<span class="ts-admin__default">%s %s</span></p>',
				$desc ? esc_html( $desc ) . '<br>' : '',
				esc_html__( 'Implicit:', 'techstore' ),
				esc_html( techstore_field_default_label( $field ) )
			);
			?>
		</td>
	</tr>
	<?php
}

/**
 * Valoarea implicită, ca text.
 *
 * @param array $field Definiția câmpului.
 * @return string
 */
function techstore_field_default_label( $field ) {
	$default = $field['default'];
	if ( 'checkbox' === $field['type'] ) {
		return $default ? __( 'activ', 'techstore' ) : __( 'oprit', 'techstore' );
	}
	if ( 'select' === $field['type'] ) {
		return (string) ( $field['options'][ $default ] ?? $default );
	}
	if ( '' === $default ) {
		return __( '(gol)', 'techstore' );
	}
	if ( in_array( $default, array( ' ', '.', ',' ), true ) ) {
		return '„' . $default . '”';
	}
	return (string) $default;
}

/**
 * Caseta de status din tabul Monedă: exemplu de preț și cursul BNR.
 */
function techstore_render_currency_status() {
	if ( ! techstore_woo_active() ) {
		return;
	}
	$fx   = get_option( TECHSTORE_FX_OPTION, array() );
	$rate = techstore_fx_rate();
	?>
	<div class="ts-admin__card ts-admin__status">
		<p><strong><?php esc_html_e( 'Exemplu preț:', 'techstore' ); ?></strong>
			<span class="ts-admin__price"><?php echo wp_kses_post( wc_price( 1299 ) ); ?></span>
			<?php if ( techstore_opt( 'alt_currency_enabled' ) ) : ?>
				<span class="ts-admin__alt"><?php echo esc_html( techstore_alt_price( 1299 ) ?: __( '(a doua monedă: lipsește cursul)', 'techstore' ) ); ?></span>
			<?php endif; ?>
		</p>
		<?php if ( techstore_opt( 'alt_currency_enabled' ) && 'bnr' === techstore_opt( 'alt_rate_source' ) ) : ?>
			<p>
				<strong><?php esc_html_e( 'Curs BNR:', 'techstore' ); ?></strong>
				<?php
				if ( $rate > 0 ) {
					/* translators: 1: moneda, 2: curs, 3: data */
					printf( esc_html__( '1 %1$s = %2$s lei (data BNR: %3$s)', 'techstore' ), esc_html( (string) techstore_opt( 'alt_currency' ) ), esc_html( number_format( $rate, 4, ',', '.' ) ), esc_html( $fx['date'] ?? '—' ) );
				} else {
					esc_html_e( 'încă nu există un curs. Apăsați „Actualizează cursul acum”.', 'techstore' );
				}
				?>
			</p>
			<?php if ( ! empty( $fx['error'] ) ) : ?>
				<p class="ts-admin__warn"><?php echo esc_html( $fx['error'] ); ?></p>
			<?php endif; ?>
			<?php if ( 'RON' !== get_option( 'woocommerce_currency' ) ) : ?>
				<p class="ts-admin__warn"><?php esc_html_e( 'Cursul BNR se aplică doar când moneda magazinului este RON. Folosiți cursul manual.', 'techstore' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-admin__inline">
			<?php wp_nonce_field( 'techstore_tool' ); ?>
			<input type="hidden" name="action" value="techstore_tool">
			<input type="hidden" name="return_tab" value="currency">
			<button type="submit" name="tool" value="fx_refresh" class="button"><?php esc_html_e( 'Actualizează cursul BNR acum', 'techstore' ); ?></button>
			<button type="submit" name="tool" value="romania" class="button" data-confirm="<?php esc_attr_e( 'Setați moneda la lei (RON), format 1.299,00 lei?', 'techstore' ); ?>"><?php esc_html_e( 'Aplică valorile pentru România', 'techstore' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Tabul Instrumente și status.
 */
function techstore_render_tools_tab() {
	$checks = techstore_system_checks();
	$backup = get_option( TECHSTORE_OPTION_BACKUP );
	$counts = array_count_values( wp_list_pluck( $checks, 'status' ) );
	?>
	<div class="ts-admin__grid">
		<div class="ts-admin__card">
			<h2><?php esc_html_e( 'Status sistem', 'techstore' ); ?></h2>
			<p class="ts-admin__summary">
				<span class="ts-pill ts-pill--ok"><?php echo (int) ( $counts['ok'] ?? 0 ); ?> OK</span>
				<span class="ts-pill ts-pill--warn"><?php echo (int) ( $counts['warn'] ?? 0 ); ?> <?php esc_html_e( 'atenționări', 'techstore' ); ?></span>
				<span class="ts-pill ts-pill--error"><?php echo (int) ( $counts['error'] ?? 0 ); ?> <?php esc_html_e( 'probleme', 'techstore' ); ?></span>
			</p>
			<table class="widefat striped ts-admin__checks"><tbody>
				<?php foreach ( $checks as $check ) : ?>
					<tr>
						<td class="ts-admin__check-icon"><span class="ts-dot ts-dot--<?php echo esc_attr( $check['status'] ); ?>"></span></td>
						<td><strong><?php echo esc_html( $check['label'] ); ?></strong><br><span class="description"><?php echo esc_html( $check['detail'] ); ?></span></td>
						<td class="ts-admin__check-fix">
							<?php if ( ! empty( $check['fix_url'] ) ) : ?>
								<a class="button button-small" href="<?php echo esc_url( $check['fix_url'] ); ?>"><?php echo esc_html( $check['fix_label'] ?? __( 'Rezolvă', 'techstore' ) ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody></table>
		</div>

		<div>
			<div class="ts-admin__card ts-admin__card--danger">
				<h2><?php esc_html_e( 'Resetare', 'techstore' ); ?></h2>
				<p><?php esc_html_e( 'Readuce toate setările temei la valorile implicite, inclusiv moneda (lei, România). Nu șterge pagini, produse sau meniuri. Copia actuală se păstrează și poate fi restaurată.', 'techstore' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'techstore_tool' ); ?>
					<input type="hidden" name="action" value="techstore_tool">
					<button type="submit" name="tool" value="reset_all" class="button button-large ts-admin__danger" data-confirm="<?php esc_attr_e( 'Resetați TOATE setările temei la valorile implicite?', 'techstore' ); ?>"><?php esc_html_e( 'Resetează tot la implicit', 'techstore' ); ?></button>
				</form>

				<?php if ( ! empty( $backup['time'] ) ) : ?>
					<hr>
					<p>
						<?php
						$reasons = array(
							'reset_all' => __( 'reset complet', 'techstore' ),
							'import'    => __( 'import', 'techstore' ),
						);
						$reason  = $reasons[ $backup['reason'] ] ?? __( 'reset tab', 'techstore' );
						/* translators: 1: data, 2: motiv */
						printf( esc_html__( 'Există o copie din %1$s (înainte de %2$s).', 'techstore' ), esc_html( wp_date( 'j F Y, H:i', (int) $backup['time'] ) ), esc_html( $reason ) );
						?>
					</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'techstore_tool' ); ?>
						<input type="hidden" name="action" value="techstore_tool">
						<button type="submit" name="tool" value="restore" class="button"><?php esc_html_e( 'Restaurează setările de dinainte', 'techstore' ); ?></button>
					</form>
				<?php endif; ?>
			</div>

			<div class="ts-admin__card">
				<h2><?php esc_html_e( 'Depanare rapidă', 'techstore' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-admin__stack">
					<?php wp_nonce_field( 'techstore_tool' ); ?>
					<input type="hidden" name="action" value="techstore_tool">
					<?php if ( techstore_opt( 'safe_mode' ) ) : ?>
						<button type="submit" name="tool" value="safe_off" class="button button-primary"><?php esc_html_e( 'Oprește Modul sigur', 'techstore' ); ?></button>
					<?php else : ?>
						<button type="submit" name="tool" value="safe_on" class="button" data-confirm="<?php esc_attr_e( 'Porniți Modul sigur? Site-ul va arăta ca Blocksy simplu până îl opriți.', 'techstore' ); ?>"><?php esc_html_e( 'Pornește Modul sigur', 'techstore' ); ?></button>
					<?php endif; ?>
					<button type="submit" name="tool" value="cache" class="button"><?php esc_html_e( 'Regenerează cache-ul și link-urile', 'techstore' ); ?></button>
					<button type="submit" name="tool" value="install_langs" class="button"><?php esc_html_e( 'Instalează limbile (română, maghiară)', 'techstore' ); ?></button>
				</form>
				<p class="description"><?php esc_html_e( 'Modul sigur arată dacă o problemă vine din tema copil. Regenerarea rezolvă erorile 404 pe pagini sau categorii noi. „Instalează limbile” descarcă din WordPress.org traducerile oficiale ale WordPress, WooCommerce și Blocksy în română și maghiară (administrarea rămâne în limba dumneavoastră).', 'techstore' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=techstore-setup' ) ); ?>"><?php esc_html_e( 'Configurare inițială (pagini, meniu, categorii)', 'techstore' ); ?></a></p>
			</div>

			<div class="ts-admin__card">
				<h2><?php esc_html_e( 'Export / import setări', 'techstore' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'techstore_tool' ); ?>
					<input type="hidden" name="action" value="techstore_tool">
					<button type="submit" name="tool" value="export" class="button"><?php esc_html_e( 'Descarcă setările (.json)', 'techstore' ); ?></button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ts-admin__stack">
					<?php wp_nonce_field( 'techstore_tool' ); ?>
					<input type="hidden" name="action" value="techstore_tool">
					<label for="ts-import"><?php esc_html_e( 'Lipiți conținutul unui fișier exportat:', 'techstore' ); ?></label>
					<textarea id="ts-import" name="import_json" rows="5" class="large-text code"></textarea>
					<button type="submit" name="tool" value="import" class="button" data-confirm="<?php esc_attr_e( 'Importați aceste setări? Cele actuale se păstrează ca o copie de restaurat.', 'techstore' ); ?>"><?php esc_html_e( 'Importă', 'techstore' ); ?></button>
				</form>
			</div>
		</div>
	</div>

	<div class="ts-admin__card">
		<h2><?php esc_html_e( 'Raport pentru suport', 'techstore' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Copiați textul și trimiteți-l când cereți ajutor. Nu conține parole sau chei.', 'techstore' ); ?></p>
		<textarea readonly rows="10" class="large-text code" onclick="this.select()"><?php echo esc_textarea( techstore_support_report( $checks ) ); ?></textarea>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Acțiuni
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_techstore_settings', 'techstore_handle_settings' );
/**
 * Salvare sau reset pentru un tab.
 */
function techstore_handle_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți permisiunea necesară.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_settings' );

	$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'general';
	if ( ! isset( techstore_settings_tabs()[ $tab ] ) ) {
		techstore_admin_redirect( 'general', 'error' );
	}
	$do = isset( $_POST['ts_do'] ) ? sanitize_key( wp_unslash( $_POST['ts_do'] ) ) : 'save';

	if ( 'reset_tab' === $do ) {
		techstore_settings_reset( $tab );
		techstore_admin_redirect( $tab, 'reset_tab' );
	}

	$input = isset( $_POST['ts'] ) && is_array( $_POST['ts'] ) ? wp_unslash( $_POST['ts'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validat câmp cu câmp mai jos.
	$keys  = array_keys( techstore_settings_defaults( $tab ) );
	techstore_settings_save( techstore_settings_sanitize( $input, false, $keys ) );
	techstore_admin_redirect( $tab, 'saved' );
}

add_action( 'admin_post_techstore_tool', 'techstore_handle_tool' );
/**
 * Instrumentele: reset, restaurare, export, import, mod sigur, cache, curs, România.
 */
function techstore_handle_tool() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nu aveți permisiunea necesară.', 'techstore' ) );
	}
	check_admin_referer( 'techstore_tool' );

	$tool       = isset( $_POST['tool'] ) ? sanitize_key( wp_unslash( $_POST['tool'] ) ) : '';
	$return_tab = isset( $_POST['return_tab'] ) ? sanitize_key( wp_unslash( $_POST['return_tab'] ) ) : 'tools';

	switch ( $tool ) {
		case 'reset_all':
			techstore_settings_reset();
			techstore_admin_redirect( 'tools', 'reset_all' );
			break;

		case 'restore':
			techstore_admin_redirect( 'tools', techstore_settings_restore_backup() ? 'restored' : 'no_backup' );
			break;

		case 'export':
			nocache_headers();
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename=techstore-setari-' . gmdate( 'Y-m-d' ) . '.json' );
			echo techstore_settings_export(); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON pentru descărcare.
			exit;

		case 'import':
			$json   = isset( $_POST['import_json'] ) ? wp_unslash( $_POST['import_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- decodat și validat în techstore_settings_import().
			$result = techstore_settings_import( (string) $json );
			if ( is_wp_error( $result ) ) {
				techstore_admin_redirect( 'tools', 'error', $result->get_error_message() );
			}
			techstore_admin_redirect( 'tools', 'imported' );
			break;

		case 'safe_on':
		case 'safe_off':
			$settings              = techstore_settings();
			$settings['safe_mode'] = ( 'safe_on' === $tool );
			techstore_settings_save( $settings );
			techstore_admin_redirect( 'tools', 'saved' );
			break;

		case 'cache':
			flush_rewrite_rules();
			if ( function_exists( 'wc_delete_product_transients' ) ) {
				wc_delete_product_transients();
			}
			wp_cache_flush();
			do_action( 'litespeed_purge_all' ); // LiteSpeed Cache, dacă e activ.
			techstore_admin_redirect( 'tools', 'cache' );
			break;

		case 'install_langs':
			techstore_admin_redirect( 'tools', techstore_install_languages() ? 'langs_ok' : 'langs_fail' );
			break;

		case 'seo_apply':
			$result = techstore_seo_apply();
			if ( ! $result['ok'] ) {
				techstore_admin_redirect( 'seo', 'seo_no_rm' );
			}
			techstore_admin_redirect( 'seo', $result['changed'] ? 'seo_ok' : 'seo_none' );
			break;

		case 'seo_restore':
			techstore_admin_redirect( 'seo', techstore_seo_restore() ? 'seo_restored' : 'seo_no_backup' );
			break;

		case 'fx_refresh':
			$result = techstore_fx_fetch();
			if ( is_wp_error( $result ) ) {
				techstore_admin_redirect( $return_tab, 'error', $result->get_error_message() );
			}
			techstore_admin_redirect( $return_tab, 'fx_ok' );
			break;

		case 'romania':
			techstore_settings_backup( 'reset_tab_currency' );
			techstore_apply_romania_currency();
			techstore_admin_redirect( $return_tab, 'romania' );
			break;
	}
	techstore_admin_redirect( 'tools', 'error' );
}

/**
 * Descarcă pachetele de limbă oficiale (WordPress, WooCommerce, Blocksy) pentru română și maghiară.
 * Nu schimbă limba site-ului sau a administrării: vitrina trece singură pe limba din adresă.
 *
 * @return bool Adevărat dacă ambele limbi sunt instalate la final.
 */
function techstore_install_languages() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-admin/includes/update.php';

	$wanted = array( 'ro_RO', 'hu_HU' );
	foreach ( $wanted as $locale ) {
		if ( ! in_array( $locale, (array) get_available_languages(), true ) ) {
			wp_download_language_pack( $locale );
		}
	}

	// Traducerile pluginurilor și ale temelor se oferă doar pentru limbile deja instalate.
	wp_clean_update_cache();
	wp_update_plugins();
	wp_update_themes();
	$upgrader = new Language_Pack_Upgrader( new Automatic_Upgrader_Skin() );
	$upgrader->bulk_upgrade();

	$installed = (array) get_available_languages();
	return ! array_diff( $wanted, $installed );
}
