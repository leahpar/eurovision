<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminSecurityTest extends WebTestCase
{
    private const AUTH = ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'test-admin'];

    /**
     * @return iterable<array{string, string}>
     */
    public static function adminApiProvider(): iterable
    {
        yield ['POST', '/admin/api/reset-votes'];
        yield ['POST', '/admin/api/update-player/usr_x'];
        yield ['DELETE', '/admin/api/delete-player/usr_x'];
    }

    /**
     * @dataProvider adminApiProvider
     */
    public function testAdminApiRequiresAuthentication(string $method, string $url): void
    {
        $client = static::createClient();
        $client->request($method, $url);

        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * @dataProvider adminApiProvider
     */
    public function testAdminApiRejectsWrongPassword(string $method, string $url): void
    {
        $client = static::createClient();
        $client->request($method, $url, [], [], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'eurovision2026']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testOldUnprotectedRoutesAreGone(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/admin/reset-votes');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testAdminPageWithPassword(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin', [], [], self::AUTH);

        $this->assertResponseIsSuccessful();
    }

    public function testAdminApiWithPasswordReachesController(): void
    {
        $client = static::createClient();
        // Joueur inexistant : le contrôleur répond une erreur métier, pas un 401
        $client->request('DELETE', '/admin/api/delete-player/usr_inexistant', [], [], self::AUTH);

        $this->assertResponseStatusCodeSame(500);
        $this->assertStringContainsString('existe pas', (string) $client->getResponse()->getContent());
    }
}
