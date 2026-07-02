<?php
/**
 * PHP CS Fixer config aligned with WordPress Coding Standards.
 *
 * @package vifania
 */

$finder = PhpCsFixer\Finder::create()
	->in(
		array(
			__DIR__ . '/plugins',
			__DIR__ . '/themes',
		)
	)
	->name( '*.php' )
	->exclude( array( 'vendor', 'node_modules', 'build' ) )
	->notPath( 'plugins/vifania-base' );

return ( new PhpCsFixer\Config() )
	->setRiskyAllowed( true )
	->setRules(
		array(
			'@PSR12'                    => true,
			'array_indentation'         => true,
			'array_syntax'              => array( 'syntax' => 'short' ),
			'blank_line_before_statement' => array(
				'statements' => array( 'return', 'try', 'throw' ),
			),
			'concat_space'              => array( 'spacing' => 'one' ),
			'indentation_type'          => true,
			'line_ending'               => true,
			'lowercase_keywords'        => true,
			'method_argument_space'     => array(
				'on_multiline' => 'ensure_fully_multiline',
			),
			'no_extra_blank_lines'      => true,
			'no_trailing_whitespace'    => true,
			'no_unused_imports'         => true,
			'ordered_imports'           => true,
			'single_blank_line_at_eof'  => true,
			'single_quote'              => true,
			'trailing_comma_in_multiline' => true,
			'visibility_required'       => true,
			'whitespace_after_comma_in_array' => true,
			'yoda_style'                => false,
		)
	)
	->setIndent( "\t" )
	->setFinder( $finder );
