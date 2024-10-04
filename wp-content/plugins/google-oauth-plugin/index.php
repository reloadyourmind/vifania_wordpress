<?php

declare( strict_types=1 );
/*
    Plugin Name: Google OAuth Plugin
    Description: A WordPress plugin to handle Google OAuth authentication.
*/
require_once __DIR__ . '/vendor/autoload.php';

use GoogleOAuth\Cache\WordPressCache;
use GoogleOAuth\OAuth\AccessToken;
use Google\Client;

// Initialize the Google OAuth client
$client = new Client();
$client->setClientId('868161742230-fnlksd08l6lcocv80qelaru117b7849f.apps.googleusercontent.com');
$client->setClientSecret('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');
$client->setRedirectUri('https://localhost/wp-admin/admin.php?page=google-oauth-settings');
$client->addScope('https://www.googleapis.com/auth/calendar');
$client->setAccessType('offline');
$client->setApprovalPrompt('force');

// Initialize the WordPress cache
$cache = new WordPressCache();

//$accessToken = new AccessToken($cache->get('google_oauth_access_token_data'));

// Render the Google OAuth settings page
function google_oauth_settings_page(): void
{
    $currentTime = new DateTime();
    $currentTimestamp = $currentTime->getTimestamp();
    global $client, $cache;
    $authUrl = $client->createAuthUrl();
    echo '<h2>Google OAuth</h2>';
    $cachedAuthData = $cache->get('google_oauth_access_token_data');
    if(false !== $cachedAuthData) {
        $tokenExpireTimestamp = $cachedAuthData['created'] + $cachedAuthData['expires_in'];
        if($tokenExpireTimestamp > $currentTimestamp) {
            $date = new DateTime();
            $date->setTimestamp($tokenExpireTimestamp);
            echo 'Токен закончится в: ' . '<strong>'.$date->format('D, d M Y H:i:s') . '</strong><br>';
            echo '<button>Удалить токен авторизации </button>' . '<br>';
        } else {
            echo '<p>Нажмите <a href="' . $authUrl . '">тут</a> для авторизации.</p>';
        }
    }

    if (null !== $_GET['code']) {
        $response = $client->fetchAccessTokenWithAuthCode($_GET['code']);
        $cache->set('google_oauth_access_token_data', $response);
        echo '<div class="updated"><p>Access token был успешно сохранен!</p></div>';
    }
}
function google_oauth_settings_menu(): void {
    add_menu_page( 'Google OAuth Settings', 'Google OAuth', 'manage_options', 'google-oauth-settings', 'google_oauth_settings_page' );
}

add_action( 'admin_menu', 'google_oauth_settings_menu' );


/**
 * This is our callback function that embeds our phrase in a WP_REST_Response
 */
function get_calendar_data(Client $client): WP_Error|WP_REST_Response|WP_HTTP_Response
{

    return rest_ensure_response( 'Hello World, this is the WordPress REST API '.print $client->isAccessTokenExpired());
}

/**
 * This function is where we register our routes for our example endpoint.
 */
function calendar_events_endpoint(): void
{
    $cache = new WordPressCache();
    register_rest_route( 'calendar/v1', '/events', [
        'methods'  => WP_REST_Server::READABLE,
        'callback' => 'get_calendar_data',
        'args' => [
            'client' => new Client($cache->get('google_oauth_access_token_data'))
        ]
    ] );
}

add_action( 'rest_api_init', 'calendar_events_endpoint' );
