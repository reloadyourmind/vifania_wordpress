<?php

declare( strict_types=1 );

namespace GoogleOAuth\Cache;

class WordPressCache implements CacheInterface
{
    public function get($key)
    {
        return get_option($key);
    }

    public function set($key, $value, $ttl = null): void
    {
        update_option($key, $value);
    }
}

