<?php
/**
 * Plugin Name: Orbita Export
 * Description: Exportuje články a stránky vrátane náhľadových obrázkov do ZIP súboru, ktorý naimportuje plugin „Import z WordPressu“ v Orbita CMS.
 * Version: 1.0.0
 * Author: Orbita
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: orbita-export
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/markdown.php';

final class Orbita_Export {
	const FORMAT  = 'orbita-export';
	const VERSION = 1;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_orbita_export', array( __CLASS__, 'download' ) );
	}

	public static function menu() {
		add_management_page( 'Export do Orbity', 'Export do Orbity', 'manage_options', 'orbita-export', array( __CLASS__, 'page' ) );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		$counts = array();
		foreach ( $types as $slug => $t ) {
			$c = wp_count_posts( $slug );
			$counts[ $slug ] = array( 'publish' => (int) ( $c->publish ?? 0 ), 'all' => (int) ( $c->publish ?? 0 ) + (int) ( $c->draft ?? 0 ) + (int) ( $c->pending ?? 0 ) + (int) ( $c->future ?? 0 ) );
		}
		?>
		<div class="wrap">
			<h1>Export do Orbity</h1>
			<p>Vytvorí ZIP s článkami, stránkami, kategóriami a obrázkami (náhľadový aj obrázky v texte). Súbor potom nahrajte v Orbite: <strong>ROZŠÍRENIA → Import z WP</strong>.</p>
			<?php if ( ! class_exists( 'ZipArchive' ) ) : ?>
				<div class="notice notice-error"><p>Na serveri chýba rozšírenie PHP <code>zip</code>, export nie je možný.</p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="orbita_export">
				<?php wp_nonce_field( 'orbita_export' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Čo exportovať</th><td>
						<?php foreach ( $types as $slug => $t ) : ?>
							<label style="display:block;margin-bottom:4px"><input type="checkbox" name="types[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, array( 'post', 'page' ), true ) ); ?>> <?php echo esc_html( $t->labels->name ); ?> <span class="description">(publikované: <?php echo (int) $counts[ $slug ]['publish']; ?>)</span></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th scope="row">Stav</th><td>
						<label style="display:block"><input type="radio" name="scope" value="publish" checked> Iba publikované</label>
						<label style="display:block"><input type="radio" name="scope" value="all"> Publikované aj koncepty, čakajúce a naplánované</label>
					</td></tr>
					<tr><th scope="row">Obrázky</th><td>
						<label><input type="checkbox" name="inline_images" value="1" checked> Pribaliť aj obrázky vložené v texte článkov</label>
					</td></tr>
					<tr><th scope="row">Rozsah</th><td>
						<label>Od čísla <input type="number" name="offset" value="0" min="0" class="small-text"></label>
						<label style="margin-left:12px">Počet <input type="number" name="limit" value="0" min="0" class="small-text"> <span class="description">(0 = všetky; pri veľkých weboch exportujte po častiach, napr. 100)</span></label>
					</td></tr>
				</table>
				<?php submit_button( 'Stiahnuť export (ZIP)', 'primary', 'submit', true, class_exists( 'ZipArchive' ) ? array() : array( 'disabled' => 'disabled' ) ); ?>
			</form>
		</div>
		<?php
	}

	public static function download() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemáte oprávnenie.', 403 );
		}
		check_admin_referer( 'orbita_export' );
		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( 'Chýba rozšírenie PHP zip.' );
		}
		@set_time_limit( 0 );
		@ini_set( 'memory_limit', '512M' );

		$valid = array_keys( get_post_types( array( 'public' => true ) ) );
		$types = isset( $_POST['types'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ), $valid ) ) : array( 'post', 'page' );
		$types = $types ? $types : array( 'post' );
		$all   = isset( $_POST['scope'] ) && 'all' === $_POST['scope'];
		$inl   = ! empty( $_POST['inline_images'] );
		$off   = max( 0, (int) ( $_POST['offset'] ?? 0 ) );
		$lim   = max( 0, (int) ( $_POST['limit'] ?? 0 ) );

		$res = self::build( $types, $all ? array( 'publish', 'draft', 'pending', 'future', 'private' ) : array( 'publish' ), $inl, $off, $lim );
		if ( is_wp_error( $res ) ) {
			wp_die( esc_html( $res->get_error_message() ) );
		}
		$file = $res['file'];
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="orbita-export-' . gmdate( 'Ymd-His' ) . '.zip"' );
		header( 'Content-Length: ' . filesize( $file ) );
		readfile( $file );
		@unlink( $file );
		exit;
	}

	/**
	 * Zostaví ZIP. Vráti array( file, counts ) alebo WP_Error.
	 */
	public static function build( array $types, array $statuses, $inline_images = true, $offset = 0, $limit = 0 ) {
		$tmp = wp_tempnam( 'orbita-export' );
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE ) ) {
			return new WP_Error( 'zip', 'ZIP sa nepodarilo vytvoriť.' );
		}
		$ids = get_posts(
			array(
				'post_type'        => $types,
				'post_status'      => $statuses,
				'posts_per_page'   => $limit ? $limit : -1,
				'offset'           => $offset,
				'orderby'          => 'date',
				'order'            => 'ASC',
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		$upload = wp_get_upload_dir();
		$media  = array(); // abs. cesta => relatívna cesta v ZIPe.
		$out    = array();
		$missing = 0;

		$add_media = function ( $abs ) use ( $zip, &$media ) {
			if ( ! $abs || ! is_file( $abs ) || ! is_readable( $abs ) ) {
				return '';
			}
			if ( isset( $media[ $abs ] ) ) {
				return $media[ $abs ];
			}
			$ext = strtolower( pathinfo( $abs, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true ) ) {
				return '';
			}
			$name = sanitize_file_name( pathinfo( $abs, PATHINFO_FILENAME ) );
			$name = ( '' === $name ? 'obrazok' : substr( $name, 0, 80 ) ) . '-' . substr( md5( $abs ), 0, 6 ) . '.' . $ext;
			$name = preg_replace( '/[^A-Za-z0-9._-]/', '-', $name );
			$rel  = 'media/' . $name;
			$zip->addFile( $abs, $rel );
			return $media[ $abs ] = $rel;
		};

		foreach ( $ids as $id ) {
			$p = get_post( $id );
			if ( ! $p ) {
				continue;
			}
			$html = $p->post_content;
			if ( function_exists( 'do_blocks' ) ) {
				$html = do_blocks( $html );
			}
			$html = do_shortcode( wpautop( $html ) );

			if ( $inline_images ) {
				$html = self::localize_images( $html, $upload, $add_media );
			}
			$md = Orbita_Export_Markdown::convert( $html );

			$featured = '';
			$alt      = '';
			$tid      = get_post_thumbnail_id( $id );
			if ( $tid ) {
				$featured = $add_media( get_attached_file( $tid ) );
				$alt      = (string) get_post_meta( $tid, '_wp_attachment_image_alt', true );
				if ( '' === $featured ) {
					$missing++;
				}
			}

			$cat = null;
			if ( 'post' === $p->post_type ) {
				$term = null;
				$prim = (int) get_post_meta( $id, '_yoast_wpseo_primary_category', true );
				if ( $prim ) {
					$term = get_term( $prim, 'category' );
				}
				if ( ! $term || is_wp_error( $term ) ) {
					$terms = get_the_terms( $id, 'category' );
					$term  = ( $terms && ! is_wp_error( $terms ) ) ? reset( $terms ) : null;
				}
				if ( $term && ! is_wp_error( $term ) ) {
					$cat = array( 'name' => $term->name, 'slug' => $term->slug, 'description' => wp_strip_all_tags( $term->description ) );
				}
			}

			$answer_key = apply_filters( 'orbita_export_answer_meta_key', 'relife_answer' );
			$answer     = (string) get_post_meta( $id, $answer_key, true );
			$seo_title  = self::first_meta( $id, array( '_yoast_wpseo_title', 'rank_math_title' ) );
			$seo_desc   = self::first_meta( $id, array( '_yoast_wpseo_metadesc', 'rank_math_description' ) );
			if ( '' === $seo_desc && '' !== $p->post_excerpt ) {
				$seo_desc = mb_substr( wp_strip_all_tags( $p->post_excerpt ), 0, 300 );
			}
			$status = 'publish' === $p->post_status ? 'published' : 'draft';

			$out[] = array(
				'wp_id'        => (int) $id,
				'type'         => 'page' === $p->post_type ? 'page' : 'post',
				'title'        => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
				'slug'         => $p->post_name,
				'status'       => $status,
				'date'         => '0000-00-00 00:00:00' === $p->post_date_gmt ? get_gmt_from_date( $p->post_date ) : $p->post_date_gmt,
				'modified'     => '0000-00-00 00:00:00' === $p->post_modified_gmt ? get_gmt_from_date( $p->post_modified ) : $p->post_modified_gmt,
				'author'       => get_the_author_meta( 'display_name', $p->post_author ),
				'category'     => $cat,
				'answer'       => $answer,
				'body'         => $md,
				'seo_title'    => $seo_title,
				'seo_desc'     => $seo_desc,
				'featured'     => $featured,
				'featured_alt' => $alt,
				'source_url'   => get_permalink( $p ),
			);
		}

		$manifest = array(
			'format'    => self::FORMAT,
			'version'   => self::VERSION,
			'generator' => 'orbita-export ' . get_file_data( __FILE__, array( 'v' => 'Version' ) )['v'],
			'created'   => gmdate( 'c' ),
			'site'      => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
			'counts'    => array( 'posts' => count( $out ), 'media' => count( $media ), 'missing_featured' => $missing ),
		);
		$zip->addFromString( 'manifest.json', wp_json_encode( $manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) );
		$zip->addFromString( 'posts.json', wp_json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR ) );
		if ( ! $zip->close() ) {
			return new WP_Error( 'zip', 'ZIP sa nepodarilo zapísať (miesto na disku?).' );
		}
		return array( 'file' => $tmp, 'counts' => $manifest['counts'] );
	}

	/** <img src="…/uploads/…"> -> <img src="orbita-media:media/x.jpg">. Veľkosti (-300x200) sa nahradia originálom. */
	private static function localize_images( $html, $upload, $add_media ) {
		return preg_replace_callback(
			'/<img\b[^>]*>/i',
			function ( $m ) use ( $upload, $add_media ) {
				$tag = $m[0];
				if ( ! preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $tag, $s ) ) {
					return $tag;
				}
				$src = html_entity_decode( $s[1], ENT_QUOTES, 'UTF-8' );
				$src = preg_replace( '#^https?:#', '', $src );
				$base = preg_replace( '#^https?:#', '', $upload['baseurl'] );
				if ( 0 !== strpos( $src, $base . '/' ) ) {
					return $tag;
				}
				$rel = substr( $src, strlen( $base ) + 1 );
				$rel = strtok( $rel, '?#' );
				// Uprednostní originál (bez prípony -300x200), inak použije nájdený súbor.
				$orig = preg_replace( '/-\d+x\d+(\.[a-z]+)$/i', '$1', $rel );
				$abs  = is_file( $upload['basedir'] . '/' . $orig ) ? $upload['basedir'] . '/' . $orig : $upload['basedir'] . '/' . $rel;
				$real = realpath( $abs );
				if ( ! $real || 0 !== strpos( $real, realpath( $upload['basedir'] ) ) ) {
					return $tag;
				}
				$zrel = $add_media( $real );
				if ( '' === $zrel ) {
					return $tag;
				}
				return preg_replace( '/\bsrc=["\'][^"\']+["\']/i', 'src="orbita-media:' . $zrel . '"', preg_replace( '/\b(srcset|sizes)=["\'][^"\']*["\']/i', '', $tag ) );
			},
			$html
		);
	}

	private static function first_meta( $id, array $keys ) {
		foreach ( $keys as $k ) {
			$v = trim( (string) get_post_meta( $id, $k, true ) );
			if ( '' !== $v && false === strpos( $v, '%%' ) ) {
				return mb_substr( $v, 0, 300 );
			}
		}
		return '';
	}
}

Orbita_Export::init();
