<?php

namespace App\Services\Credibled;

// add/update by tanmay das 11-12-26: Credibled not configured or not reachable (timeout, DNS, TLS) -- no HTTP response
class CredibledConnectionException extends CredibledException
{
}
