<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LiveSyncControllerTest extends WebTestCase
{
    public function testUnknownContestantIsRejected(): void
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
