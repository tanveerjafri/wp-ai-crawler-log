<?php
/**
 * Known AI crawlers and AI assistants that send visitors.
 *
 * @package AI_Crawler_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI crawlers, keyed by the token in their user agent.
 *
 * Each entry: company, purpose (search, user or training).
 *
 * @return array
 */
function aicl_crawlers() {
	$crawlers = array(
		'OAI-SearchBot'         => array( 'OpenAI', 'search' ),
		'ChatGPT-User'          => array( 'OpenAI', 'user' ),
		'GPTBot'                => array( 'OpenAI', 'training' ),
		'Claude-SearchBot'      => array( 'Anthropic', 'search' ),
		'Claude-User'           => array( 'Anthropic', 'user' ),
		'ClaudeBot'             => array( 'Anthropic', 'training' ),
		'anthropic-ai'          => array( 'Anthropic', 'training' ),
		'PerplexityBot'         => array( 'Perplexity', 'search' ),
		'Perplexity-User'       => array( 'Perplexity', 'user' ),
		'Google-CloudVertexBot' => array( 'Google', 'user' ),
		'Amazonbot'             => array( 'Amazon', 'search' ),
		'DuckAssistBot'         => array( 'DuckDuckGo', 'search' ),
		'MistralAI-User'        => array( 'Mistral', 'user' ),
		'meta-externalagent'    => array( 'Meta', 'training' ),
		'meta-externalfetcher'  => array( 'Meta', 'user' ),
		'cohere-ai'             => array( 'Cohere', 'user' ),
		'YouBot'                => array( 'You.com', 'search' ),
		'CCBot'                 => array( 'Common Crawl', 'training' ),
		'Bytespider'            => array( 'ByteDance', 'training' ),
		'Diffbot'               => array( 'Diffbot', 'training' ),
	);
	return apply_filters( 'aicl_crawlers', $crawlers );
}

/**
 * AI assistants that send visitors, keyed by referrer host.
 *
 * @return array Host => assistant name.
 */
function aicl_referrers() {
	$hosts = array(
		'chatgpt.com'           => 'ChatGPT',
		'chat.openai.com'       => 'ChatGPT',
		'perplexity.ai'         => 'Perplexity',
		'claude.ai'             => 'Claude',
		'gemini.google.com'     => 'Gemini',
		'copilot.microsoft.com' => 'Copilot',
		'chat.mistral.ai'       => 'Le Chat',
		'chat.deepseek.com'     => 'DeepSeek',
		'grok.com'              => 'Grok',
		'meta.ai'               => 'Meta AI',
		'you.com'               => 'You.com',
		'poe.com'               => 'Poe',
	);
	return apply_filters( 'aicl_referrers', $hosts );
}

/**
 * The AI crawler in a user agent string, or an empty string.
 *
 * @param string $ua User agent.
 * @return string
 */
function aicl_match_crawler( $ua ) {
	$ua = strtolower( (string) $ua );
	if ( '' === $ua ) {
		return '';
	}
	foreach ( array_keys( aicl_crawlers() ) as $token ) {
		if ( false !== strpos( $ua, strtolower( $token ) ) ) {
			return $token;
		}
	}
	return '';
}

/**
 * The AI assistant a visitor came from, by referrer or utm_source, or an empty string.
 *
 * @param string $referer    Referrer URL.
 * @param string $utm_source utm_source value.
 * @return string
 */
function aicl_match_referrer( $referer, $utm_source = '' ) {
	$hosts = aicl_referrers();
	$check = array();
	$host  = strtolower( (string) wp_parse_url( (string) $referer, PHP_URL_HOST ) );
	if ( '' !== $host ) {
		$check[] = $host;
	}
	if ( '' !== $utm_source ) {
		$check[] = strtolower( $utm_source );
	}
	foreach ( $check as $candidate ) {
		$candidate = preg_replace( '/^www\./', '', $candidate );
		foreach ( $hosts as $domain => $name ) {
			if ( $candidate === $domain || substr( $candidate, -strlen( '.' . $domain ) ) === '.' . $domain ) {
				return $name;
			}
		}
	}
	return '';
}

/**
 * Plain label for a purpose.
 *
 * @param string $purpose Purpose key.
 * @return string
 */
function aicl_purpose_label( $purpose ) {
	$labels = array(
		'search'   => __( 'AI search', 'ai-crawler-log' ),
		'user'     => __( 'User request', 'ai-crawler-log' ),
		'training' => __( 'Model training', 'ai-crawler-log' ),
	);
	return isset( $labels[ $purpose ] ) ? $labels[ $purpose ] : $purpose;
}
