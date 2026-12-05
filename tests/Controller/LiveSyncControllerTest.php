<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LiveSyncControllerTest extends WebTestCase
{
    private const AUTH = ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'test-admin'];

    public function testSetCurrentContestantRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('POST', '/admin/api/set-current-contestant/XXX');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testUnknownContestantIsRejected(): void
    {
        $client = static::createClient();
        $client->request('POST', '/admin/api/set-current-contestant/XXX', [], [], self::AUTH);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testOldUnprotectedRouteIsGone(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/set-current-contestant/XXX');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testSseRouteIsGone(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/sse/current-contestant');

        $this->assertResponseStatusCodeSame(404);
    }
}
