<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class TellglassApi extends BaseConfig
{
    /** Requests per minute for unauthenticated clients (Go RATE_LIMIT_PUBLIC). */
    public int $rateLimitPublic = 10;

    /** Requests per minute for researchers (Go RATE_LIMIT_RESEARCHER). */
    public int $rateLimitResearcher = 100;

    /** Requests per minute for partners/admins (Go RATE_LIMIT_PARTNER). */
    public int $rateLimitPartner = 1000;

    /** JWT lifetime in seconds (Go default 168h). */
    public int $jwtTtl = 604800;

    public function __construct()
    {
        parent::__construct();

        $this->rateLimitPublic     = (int) env('RATE_LIMIT_PUBLIC', $this->rateLimitPublic);
        $this->rateLimitResearcher = (int) env('RATE_LIMIT_RESEARCHER', $this->rateLimitResearcher);
        $this->rateLimitPartner    = (int) env('RATE_LIMIT_PARTNER', $this->rateLimitPartner);
        $this->jwtTtl              = (int) env('JWT_TTL', $this->jwtTtl);
    }
}
