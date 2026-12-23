<?php

namespace App;

use App\Models\ImapConnection;
use Throwable;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;

class ImapConnectionTester
{
    public function test(ImapConnection|array $connectionOrData): array
    {
        $results = [
            'connection' => false,
            'inbox_listable' => false,
            'message' => '',
        ];

        try {
            if (is_array($connectionOrData)) {
                $client = $this->createClientFromArray($connectionOrData);
            } else {
                $client = $this->createClient($connectionOrData);
            }

            $client->connect();

            $results['connection'] = true;

            try {
                $folder = $client->getFolder('INBOX');

                if ($folder === null) {
                    $results['message'] = 'The INBOX folder could not be found.';
                    $client->disconnect();

                    return $results;
                }

                $folder->query()->limit(1)->get();

                $results['inbox_listable'] = true;
                $results['message'] = 'Connection test successful. INBOX is accessible.';
            } catch (Throwable $e) {
                $results['message'] = 'Connected successfully, but failed to access INBOX: '.$e->getMessage();
            } finally {
                $client->disconnect();
            }
        } catch (Throwable $e) {
            $results['message'] = 'Connection failed: '.$e->getMessage();
        }

        return $results;
    }

    private function createClient(ImapConnection $connection): Client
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

    /**
     * @param  array{hostname: string, port: int, security: ImapConnectionSecurity, username: string, password: string}  $data
     */
    private function createClientFromArray(array $data): Client
    {
        return (new ClientManager)->make([
            'host' => $data['hostname'],
            'port' => $data['port'],
            'protocol' => 'imap',
            'encryption' => $data['security']->value,
            'validate_cert' => true,
            'username' => $data['username'],
            'password' => $data['password'],
        ]);
    }
}
