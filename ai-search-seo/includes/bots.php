<?php
/**
 * Known AI crawlers and what each one is for.
 *
 * @package AI_Search_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI crawlers, keyed by user agent.
 *
 * Purposes:
 * - search:   finds pages to show and link in AI search answers.
 * - user:     fetches a page when a person asks an assistant about it.
 * - training: collects content to train AI models.
 *
 * @return array
 */
function aiss_bots() {
	$bots = array(
		'OAI-SearchBot'      => array( 'OpenAI', 'search', 'ChatGPT search results' ),
		'ChatGPT-User'       => array( 'OpenAI', 'user', 'Pages a ChatGPT user asks about' ),
		'GPTBot'             => array( 'OpenAI', 'training', 'Training OpenAI models' ),
		'Claude-SearchBot'   => array( 'Anthropic', 'search', 'Claude search results' ),
		'Claude-User'        => array( 'Anthropic', 'user', 'Pages a Claude user asks about' ),
		'ClaudeBot'          => array( 'Anthropic', 'training', 'Training Claude models' ),
		'PerplexityBot'      => array( 'Perplexity', 'search', 'Perplexity search results' ),
		'Perplexity-User'    => array( 'Perplexity', 'user', 'Pages a Perplexity user asks about' ),
		'Google-Extended'    => array( 'Google', 'training', 'Gemini training and grounding (does not affect Google Search)' ),
		'Applebot-Extended'  => array( 'Apple', 'training', 'Apple Intelligence training (does not affect Siri or Spotlight)' ),
		'Amazonbot'          => array( 'Amazon', 'search', 'Alexa and Amazon answers' ),
		'DuckAssistBot'      => array( 'DuckDuckGo', 'search', 'DuckDuckGo AI answers' ),
		'MistralAI-User'     => array( 'Mistral', 'user', 'Pages a Le Chat user asks about' ),
		'meta-externalagent' => array( 'Meta', 'training', 'Training Meta AI models' ),
		'CCBot'              => array( 'Common Crawl', 'training', 'Open web dataset used to train many models' ),
		'Bytespider'         => array( 'ByteDance', 'training', 'Training ByteDance models' ),
	);
	return apply_filters( 'aiss_bots', $bots );
}

/**
 * Whether a crawler is allowed by the current settings.
 *
 * @param string $agent User agent.
 * @return bool
 */
function aiss_bot_allowed( $agent ) {
	$rules = (array) aiss_get( 'bots' );
	return ! isset( $rules[ $agent ] ) || 'block' !== $rules[ $agent ];
}

/**
 * Plain label for a purpose.
 *
 * @param string $purpose Purpose key.
 * @return string
 */
function aiss_purpose_label( $purpose ) {
	$labels = array(
		'search'   => __( 'AI search', 'ai-search-seo' ),
		'user'     => __( 'User request', 'ai-search-seo' ),
		'training' => __( 'Model training', 'ai-search-seo' ),
	);
	return isset( $labels[ $purpose ] ) ? $labels[ $purpose ] : $purpose;
}
