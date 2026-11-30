<?php
/**
 * Tests des couleurs que le thème déclare dans theme.json.
 *
 * @package fabienclement-dev
 */

use PHPUnit\Framework\TestCase;

/**
 * Les couleurs du thème, sans WordPress.
 */
final class Couleurs_Test extends TestCase {

	/**
	 * Le contraste minimal d'un texte courant, au niveau AA des WCAG.
	 */
	private const CONTRASTE_TEXTE = 4.5;

	/**
	 * Le contraste minimal d'un élément d'interface, au niveau AA des WCAG.
	 */
	private const CONTRASTE_INTERFACE = 3.0;

	/**
	 * Rend le contenu de theme.json.
	 *
	 * @return array{settings: array{color: array{palette: list<array{slug: string, name: string, color: string}>}}, styles: array{elements: array{link: array{color: array{text: string}, ':focus': array{outline: array{color: string}}}}}}
	 */
	private function theme_json(): array {
		$contenu = file_get_contents( dirname( __DIR__ ) . '/theme.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		/**
		 * Le contenu décodé de theme.json.
		 *
		 * @var array{settings: array{color: array{palette: list<array{slug: string, name: string, color: string}>}}, styles: array{elements: array{link: array{color: array{text: string}, ':focus': array{outline: array{color: string}}}}}} $theme
		 */
		$theme = json_decode( (string) $contenu, true, 512, JSON_THROW_ON_ERROR );

		return $theme;
	}

	/**
	 * Rend la couleur hexadécimale de chaque slug de la palette.
	 *
	 * @return array<string, string>
	 */
	private function palette(): array {
		$couleurs = array();

		foreach ( $this->theme_json()['settings']['color']['palette'] as $couleur ) {
			$couleurs[ $couleur['slug'] ] = strtolower( $couleur['color'] );
		}

		return $couleurs;
	}

	/**
	 * Rend la couleur hexadécimale qu'une variable de la palette désigne.
	 *
	 * @param string $variable La valeur CSS, comme « var(--wp--preset--color--encre) ».
	 */
	private function couleur_de( string $variable ): string {
		$this->assertMatchesRegularExpression( '/^var\(--wp--preset--color--([a-z-]+)\)$/', $variable );

		$slug = (string) preg_replace( '/^var\(--wp--preset--color--([a-z-]+)\)$/', '$1', $variable );

		$this->assertArrayHasKey( $slug, $this->palette() );

		return $this->palette()[ $slug ];
	}

	/**
	 * Rend la luminance relative d'une couleur, selon la formule des WCAG 2.
	 *
	 * @param string $hexadecimal La couleur, comme « #1e2a3a ».
	 */
	private function luminance( string $hexadecimal ): float {
		$canaux = array_map(
			static function ( string $canal ): float {
				$valeur = hexdec( $canal ) / 255;

				return $valeur <= 0.04045 ? $valeur / 12.92 : ( ( $valeur + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( ltrim( $hexadecimal, '#' ), 2 )
		);

		return 0.2126 * $canaux[0] + 0.7152 * $canaux[1] + 0.0722 * $canaux[2];
	}

	/**
	 * Rend le rapport de contraste entre deux couleurs, selon la formule des WCAG 2.
	 *
	 * @param string $premiere La première couleur.
	 * @param string $seconde  La seconde couleur.
	 */
	private function contraste( string $premiere, string $seconde ): float {
		$claire = max( $this->luminance( $premiere ), $this->luminance( $seconde ) );
		$foncee = min( $this->luminance( $premiere ), $this->luminance( $seconde ) );

		return ( $claire + 0.05 ) / ( $foncee + 0.05 );
	}

	/**
	 * La palette ne porte plus le bleu que Fabien a écarté le 28/11/2026.
	 */
	public function test_la_palette_ne_porte_plus_le_bleu_ecarte(): void {
		$this->assertNotContains( '#0b5cad', $this->palette() );
	}

	/**
	 * L'accent de la palette est l'or du logo.
	 */
	public function test_l_accent_est_l_or_du_logo(): void {
		$this->assertSame( '#c89600', $this->palette()['accent'] ?? null );
	}

	/**
	 * La palette porte l'encre de la charte.
	 */
	public function test_la_palette_porte_l_encre(): void {
		$this->assertSame( '#1e2a3a', $this->palette()['encre'] ?? null );
	}

	/**
	 * Le texte d'un lien atteint le contraste d'un texte courant sur le fond.
	 */
	public function test_le_texte_des_liens_contraste_avec_le_fond(): void {
		$couleur_lien = $this->couleur_de( $this->theme_json()['styles']['elements']['link']['color']['text'] );

		$this->assertGreaterThanOrEqual(
			self::CONTRASTE_TEXTE,
			$this->contraste( $couleur_lien, $this->palette()['fond'] )
		);
	}

	/**
	 * Le contour de focus d'un lien atteint le contraste d'un élément d'interface sur le fond.
	 */
	public function test_le_contour_de_focus_contraste_avec_le_fond(): void {
		$couleur_contour = $this->couleur_de( $this->theme_json()['styles']['elements']['link'][':focus']['outline']['color'] );

		$this->assertGreaterThanOrEqual(
			self::CONTRASTE_INTERFACE,
			$this->contraste( $couleur_contour, $this->palette()['fond'] )
		);
	}
}
