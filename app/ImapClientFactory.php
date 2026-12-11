<?php

namespace App;

use App\Models\ImapConnection;
use Webklex\PHPIMAP\Client;

interface ImapClientFactory
{
    public function make(ImapConnection $connection): Client;
}
