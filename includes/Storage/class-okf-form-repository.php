<?php
/**
 * FormRepository: CPT okf_form + _okf_form-Meta.
 */

namespace Oikode\Forms\Storage;

use Oikode\Forms\Domain\FormSchema;

defined( 'ABSPATH' ) || exit;

final class FormRepository {

	const CPT = 'okf_form';

	public static function register_cpt(): void {
		register_post_type( self::CPT, [
			'label'               => __( 'Forms', 'oikode-forms' ),
			'public'              => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'supports'            => [ 'title', 'revisions' ],
			'capability_type'     => 'post',
			'exclude_from_search' => true,
		] );
	}

	public static function get( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		return self::row( $post );
	}

	public static function get_by_slug( string $slug ): ?array {
		$posts = get_posts( [ 'post_type' => self::CPT, 'name' => $slug, 'posts_per_page' => 1 ] );
		return $posts ? self::row( $posts[0] ) : null;
	}

	/** @return array[] */
	public static function all(): array {
		$posts = get_posts( [ 'post_type' => self::CPT, 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
		return array_map( [ self::class, 'row' ], $posts );
	}

	public static function count(): int {
		$c = wp_count_posts( self::CPT );
		return (int) ( $c->publish ?? 0 ) + (int) ( $c->draft ?? 0 ) + (int) ( $c->private ?? 0 );
	}

	private static function row( \WP_Post $post ): array {
		return [
			'id'     => $post->ID,
			'title'  => $post->post_title,
			'slug'   => $post->post_name,
			'status' => $post->post_status,
			'schema' => FormSchema::normalize( get_post_meta( $post->ID, FormSchema::META, true ) ),
		];
	}

	/** @return int|\WP_Error */
	public static function save( array $form ) {
		$id    = absint( $form['id'] ?? 0 );
		$title = sanitize_text_field( $form['title'] ?? __( 'Untitled form', 'oikode-forms' ) );

		$post_id = wp_insert_post( [
			'ID'          => $id ?: 0,
			'post_type'   => self::CPT,
			'post_title'  => $title,
			'post_name'   => sanitize_title( $form['slug'] ?? $title ),
			'post_status' => 'publish',
		], true );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		if ( isset( $form['schema'] ) ) {
			update_post_meta( $post_id, FormSchema::META, FormSchema::normalize( $form['schema'] ) );
		}
		return $post_id;
	}

	public static function delete( int $id ): bool {
		return (bool) wp_delete_post( $id, true );
	}
}
