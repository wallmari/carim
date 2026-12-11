<?php

namespace App;

use App\Models\ImapConnection;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;

class WebklexImapClientFactory implements ImapClientFactory
{
    public function make(ImapConnection $connection): Client
    {
        return (new ClientManager)->make([
            'host' => $connection->hostname,
            'port' => $connection->port,
            'protocol' => 'imap',
            'encryption' => $connection->security->value,
            'validate_cert' => true,
            'username' => $connection->username,
            'password' => $connection->password,
        ]);
    }
}
