<?php
/**
 * Example 6 — In-database block upgrade (WP-CLI).
 *
 * Scenario:     Migrate stored post content when a block's class name or
 *               attribute has changed. Editing every post by hand is not viable;
 *               a global find-and-replace corrupts markup.
 * Teaches:      The HTML API in a real pipeline — combine parse_blocks() (block
 *               grammar) with WP_HTML_Tag_Processor (attribute mutation inside
 *               innerHTML) and persist via wp_update_post(), all wrapped in a
 *               WP-CLI command with --dry-run.
 * Hooked into:  WP_CLI::add_command() when WP_CLI is defined.
 * Blog chapter: 6.
 *
 * Demo migration target (provisional): rename the "has-drop-cap" class on
 * core/paragraph blocks to "has-lead-paragraph". Change RENAME_FROM / RENAME_TO
 * to fit your own migration.
 *
 * Usage:
 *   wp html-api upgrade-blocks --dry-run
 *   wp html-api upgrade-blocks --post-type=post --batch=200
 *
 * @package HtmlApiExamples
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

WP_CLI::add_command( 'html-api upgrade-blocks', 'Html_Api_Examples_Block_Upgrade_Command' );

class Html_Api_Examples_Block_Upgrade_Command {

	const TARGET_BLOCK = 'core/paragraph';
	const RENAME_FROM  = 'has-drop-cap';
	const RENAME_TO    = 'has-lead-paragraph';

	/**
	 * Rename a CSS class on all matching blocks across stored post content.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Show what would change without writing to the database.
	 *
	 * [--post-type=<type>]
	 * : Restrict to a single post type. Default: any.
	 *
	 * [--batch=<n>]
	 * : Posts per batch. Default: 100.
	 *
	 * @when after_wp_load
	 */
	public function __invoke( $args, $assoc_args ) {
		$dry_run    = ! empty( $assoc_args['dry-run'] );
		$post_type  = isset( $assoc_args['post-type'] ) ? sanitize_key( $assoc_args['post-type'] ) : 'any';
		$batch_size = isset( $assoc_args['batch'] ) ? max( 1, (int) $assoc_args['batch'] ) : 100;

		$paged   = 1;
		$touched = 0;
		$scanned = 0;

		do {
			$query = new WP_Query(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'any',
					'posts_per_page' => $batch_size,
					'paged'          => $paged,
					's'              => self::RENAME_FROM, // Quick filter — skip posts that clearly can't match.
					'no_found_rows'  => true,
					'fields'         => 'ids',
				)
			);

			if ( empty( $query->posts ) ) {
				break;
			}

			foreach ( $query->posts as $post_id ) {
				++$scanned;
				$post = get_post( $post_id );
				if ( ! $post ) {
					continue;
				}

				$new_content = $this->rewrite_post_content( $post->post_content );
				if ( null === $new_content || $new_content === $post->post_content ) {
					continue;
				}

				++$touched;
				WP_CLI::log( sprintf( 'Post %d (%s): would update.', $post_id, $post->post_type ) );

				if ( ! $dry_run ) {
					wp_update_post(
						array(
							'ID'           => $post_id,
							'post_content' => $new_content,
						),
						true
					);
				}
			}

			++$paged;
		} while ( ! empty( $query->posts ) );

		WP_CLI::success(
			sprintf(
				'%s. Scanned %d, %s %d.',
				$dry_run ? 'Dry run complete' : 'Migration complete',
				$scanned,
				$dry_run ? 'would touch' : 'updated',
				$touched
			)
		);
	}

	/**
	 * Walk blocks recursively; rewrite matching blocks' innerHTML/innerContent
	 * with WP_HTML_Tag_Processor.
	 *
	 * @param string $content Raw post_content.
	 * @return string|null Rewritten content, or null on parse failure.
	 */
	private function rewrite_post_content( $content ) {
		$blocks = parse_blocks( $content );
		if ( empty( $blocks ) ) {
			return null;
		}
		$blocks = $this->walk_blocks( $blocks );
		return serialize_blocks( $blocks );
	}

	private function walk_blocks( $blocks ) {
		foreach ( $blocks as &$block ) {
			if ( isset( $block['blockName'] ) && self::TARGET_BLOCK === $block['blockName'] ) {
				$block = $this->rewrite_block( $block );
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$block['innerBlocks'] = $this->walk_blocks( $block['innerBlocks'] );
			}
		}
		unset( $block );
		return $blocks;
	}

	private function rewrite_block( $block ) {
		if ( empty( $block['innerHTML'] ) && empty( $block['innerContent'] ) ) {
			return $block;
		}

		$block['innerHTML'] = $this->rewrite_class( (string) $block['innerHTML'] );

		if ( ! empty( $block['innerContent'] ) ) {
			foreach ( $block['innerContent'] as $i => $chunk ) {
				if ( is_string( $chunk ) ) {
					$block['innerContent'][ $i ] = $this->rewrite_class( $chunk );
				}
			}
		}

		return $block;
	}

	private function rewrite_class( $html ) {
		if ( false === strpos( $html, self::RENAME_FROM ) ) {
			return $html;
		}
		$processor = new WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag() ) {
			if ( $processor->has_class( self::RENAME_FROM ) ) {
				$processor->remove_class( self::RENAME_FROM );
				$processor->add_class( self::RENAME_TO );
			}
		}
		return $processor->get_updated_html();
	}
}
