<?php

declare( strict_types=1 );

namespace GoogleOAuth\OAuth;

class AccessToken
{
    public function __construct(
        private ?string $token = null
    )
    {
    }

    public function getToken(): ?string
    {
        return $this->token;
    }
}
