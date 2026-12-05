<?php

namespace App\Tests\Service;

use App\Service\ConfigService;
use App\Service\VoteService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Filesystem\Filesystem;

class VoteServiceTest extends TestCase
{
    private string $projectDir;
    private string $votesFilePath;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir() . '/vote-service-test-' . bin2hex(random_bytes(4));
        $this->filesystem->mkdir([$this->projectDir . '/config/data', $this->projectDir . '/var/storage']);
        $this->votesFilePath = $this->projectDir . '/var/storage/votes_test.json';

        file_put_contents($this->projectDir . '/config/data/test.json', json_encode([
            'edition' => 'Test Edition',
            'teams' => ['Team Test 1', 'Team Test 2'],
            'performances' => [
                'TST' => [
                    'name' => 'Test Country',
                    'flagType' => 'emoji',
                    'flag' => '🏁',
                    'metadata' => ['artist' => 'Test Artist', 'song' => 'Test Song'],
                ],
                'DUM' => [
                    'name' => 'Dummy Country',
                    'flagType' => 'emoji',
                    'flag' => '🏴',
                    'metadata' => ['artist' => 'Dummy Artist', 'song' => 'Dummy Song'],
                ],
            ],
        ]));
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    /**
     * Crée un nouveau service (équivalent d'une nouvelle requête HTTP).
     *
     * @param array<string, array{pseudo: string, team: string, scores: array<string, int>}>|null $votes
     */
    private function createService(?array $votes = null): VoteService
    {
        if ($votes !== null) {
            file_put_contents($this->votesFilePath, json_encode(['votes' => $votes]));
        }

        $parameterBag = new ParameterBag([
            'app.mode' => 'test',
            'kernel.project_dir' => $this->projectDir,
        ]);

        return new VoteService(
            $parameterBag,
            $this->filesystem,
            new ConfigService($parameterBag, $this->filesystem)
        );
    }

    /**
     * @return array<string, array{pseudo: string, team: string, scores: array<string, int>}>
     */
    private function threeVoters(): array
    {
        return [
            'usr_1' => ['pseudo' => 'Alice', 'team' => 'Team Test 1', 'scores' => ['TST' => 8, 'DUM' => 5]],
            'usr_2' => ['pseudo' => 'Bob', 'team' => 'Team Test 2', 'scores' => ['TST' => 6, 'DUM' => 9]],
            'usr_3' => ['pseudo' => 'Chloé', 'team' => 'Team Test 1', 'scores' => ['TST' => 10, 'DUM' => 3]],
        ];
    }

    public function testNoVotesFileMeansNoVotes(): void
    {
        $this->assertSame([], $this->createService()->getAllVotes());
    }

    public function testGetAllVotes(): void
    {
        $votes = $this->createService($this->threeVoters())->getAllVotes();

        $this->assertCount(3, $votes);
        $this->assertSame('Alice', $votes['usr_1']['pseudo']);
        $this->assertSame(8, $votes['usr_1']['scores']['TST']);
    }

    public function testGetUserVotesByPseudo(): void
    {
        $service = $this->createService($this->threeVoters());

        $userVotes = $service->getUserVotes('Bob');
        $this->assertNotNull($userVotes);
        $this->assertSame('Team Test 2', $userVotes['team']);

        $this->assertNull($service->getUserVotes('Inconnu'));
    }

    public function testGetUserByUserId(): void
    {
        $service = $this->createService($this->threeVoters());

        $user = $service->getUserByUserId('usr_3');
        $this->assertNotNull($user);
        $this->assertSame('usr_3', $user['userId']);
        $this->assertSame('Chloé', $user['userData']['pseudo']);

        $this->assertNull($service->getUserByUserId('usr_inconnu'));
    }

    public function testSaveUserVotesCreatesUserWithGeneratedId(): void
    {
        $result = $this->createService()->saveUserVotes('Alice', 'Team Test 2', ['TST' => 9, 'DUM' => 7]);

        $this->assertTrue($result['success']);
        $this->assertStringStartsWith('usr_', $result['userId']);

        // Relecture depuis le disque avec un nouveau service
        $saved = $this->createService()->getUserByUserId($result['userId']);
        $this->assertNotNull($saved);
        $this->assertSame('Alice', $saved['userData']['pseudo']);
        $this->assertSame('Team Test 2', $saved['userData']['team']);
        $this->assertSame(['TST' => 9, 'DUM' => 7], $saved['userData']['scores']);
    }

    public function testSaveUserVotesWithoutScoresCreatesProfile(): void
    {
        // Utilisé à la connexion pour obtenir un userId
        $result = $this->createService()->saveUserVotes('Alice', 'Team Test 1', []);

        $saved = $this->createService()->getUserByUserId($result['userId']);
        $this->assertNotNull($saved);
        $this->assertSame([], $saved['userData']['scores']);
    }

    public function testSaveUserVotesReusesIdOfExistingPseudo(): void
    {
        $result = $this->createService($this->threeVoters())->saveUserVotes('Alice', 'Team Test 1', ['TST' => 1]);

        $this->assertSame('usr_1', $result['userId']);
        $this->assertCount(3, $this->createService()->getAllVotes());
    }

    /**
     * @dataProvider pseudoVariantsProvider
     */
    public function testReconnectWithPseudoVariantFindsSameAccount(string $typed): void
    {
        $result = $this->createService($this->threeVoters())->saveUserVotes($typed, 'Team Test 1', []);

        $this->assertSame('usr_1', $result['userId']);
        $votes = $this->createService()->getAllVotes();
        $this->assertCount(3, $votes);
        // Orthographe d'origine et votes conservés
        $this->assertSame('Alice', $votes['usr_1']['pseudo']);
        $this->assertSame(['TST' => 8, 'DUM' => 5], $votes['usr_1']['scores']);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function pseudoVariantsProvider(): iterable
    {
        yield ['alice'];
        yield ['ALICE'];
        yield [' Alice '];
        yield ["Alice\n"];
    }

    public function testGetUserVotesIgnoresCase(): void
    {
        $this->assertNotNull($this->createService($this->threeVoters())->getUserVotes('chloé'));
    }

    public function testReconnectIgnoresAccents(): void
    {
        $result = $this->createService($this->threeVoters())->saveUserVotes('CHLOE', 'Team Test 1', []);

        $this->assertSame('usr_3', $result['userId']);
        $votes = $this->createService()->getAllVotes();
        $this->assertCount(3, $votes);
        $this->assertSame('Chloé', $votes['usr_3']['pseudo']);
    }

    public function testDifferentEmojiPseudosAreDifferentAccounts(): void
    {
        $service = $this->createService();
        $first = $service->saveUserVotes('🎤🎤', 'Team Test 1', []);
        $second = $this->createService()->saveUserVotes('🎉🎉', 'Team Test 1', []);

        $this->assertNotSame($first['userId'], $second['userId']);
    }

    public function testReconnectKeepsExistingTeam(): void
    {
        // Bob est en Team Test 2 : se reconnecter en choisissant Team Test 1 ne le fait pas changer de camp
        $result = $this->createService($this->threeVoters())->saveUserVotes('bob', 'Team Test 1', []);

        $user = $this->createService()->getUserByUserId($result['userId']);
        $this->assertNotNull($user);
        $this->assertSame('usr_2', $result['userId']);
        $this->assertSame('Team Test 2', $user['userData']['team']);
    }

    public function testAdminCanStillChangeTeam(): void
    {
        $this->createService($this->threeVoters())->updateUser('usr_2', 'Bob', 'Team Test 1');

        $user = $this->createService()->getUserByUserId('usr_2');
        $this->assertNotNull($user);
        $this->assertSame('Team Test 1', $user['userData']['team']);
    }

    public function testNewPseudoIsTrimmed(): void
    {
        $result = $this->createService()->saveUserVotes('  Jean   Paul ', 'Team Test 1', []);

        $user = $this->createService()->getUserByUserId($result['userId']);
        $this->assertNotNull($user);
        $this->assertSame('Jean Paul', $user['userData']['pseudo']);
    }

    public function testBlankPseudoThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService()->saveUserVotes('   ', 'Team Test 1', []);
    }

    public function testUpdateUserWithPseudoVariantOfAnotherPlayerThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService($this->threeVoters())->updateUser('usr_1', 'BOB', 'Team Test 1');
    }

    public function testPartialVoteUpdateKeepsOtherScores(): void
    {
        $this->createService($this->threeVoters())->saveUserVotes('Alice', 'Team Test 1', ['TST' => 10], 'usr_1');

        $saved = $this->createService()->getUserByUserId('usr_1');
        $this->assertNotNull($saved);
        $this->assertSame(10, $saved['userData']['scores']['TST']);
        $this->assertSame(5, $saved['userData']['scores']['DUM']);
    }

    public function testSaveUserVotesWithEmptyPseudoThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService()->saveUserVotes('', 'Team Test 1', ['TST' => 8]);
    }

    public function testSaveUserVotesWithInvalidTeamThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService()->saveUserVotes('Alice', 'Invalid Team', ['TST' => 8]);
    }

    public function testSaveUserVotesIgnoresUnknownPerformances(): void
    {
        $result = $this->createService()->saveUserVotes('Alice', 'Team Test 1', ['XXX' => 8, 'TST' => 4]);

        $saved = $this->createService()->getUserByUserId($result['userId']);
        $this->assertNotNull($saved);
        $this->assertSame(['TST' => 4], $saved['userData']['scores']);
    }

    /**
     * @dataProvider outOfRangeScoreProvider
     */
    public function testSaveUserVotesWithOutOfRangeScoreThrows(int $score): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService()->saveUserVotes('Alice', 'Team Test 1', ['TST' => $score]);
    }

    /**
     * @return iterable<array{int}>
     */
    public static function outOfRangeScoreProvider(): iterable
    {
        yield [-1];
        yield [11];
    }

    public function testCalculateRanking(): void
    {
        $ranking = $this->createService($this->threeVoters())->calculateRanking();

        $this->assertCount(2, $ranking);
        // TST : (8+6+10)/3 = 8 ; DUM : (5+9+3)/3 ≈ 5.67
        $this->assertSame(['TST', 'DUM'], array_keys($ranking));
        $this->assertEqualsWithDelta(8.0, $ranking['TST']['averageScore'], 0.01);
        $this->assertSame(3, $ranking['TST']['totalVotes']);
        $this->assertEqualsWithDelta(17 / 3, $ranking['DUM']['averageScore'], 0.01);
        $this->assertSame('Test Artist', $ranking['TST']['artist']);
        $this->assertSame('Test Song', $ranking['TST']['song']);
    }

    public function testCalculateRankingWithoutVotes(): void
    {
        $ranking = $this->createService()->calculateRanking();

        $this->assertCount(2, $ranking);
        $this->assertSame(0, $ranking['TST']['totalVotes']);
    }

    public function testGetTeamRanking(): void
    {
        $ranking = $this->createService($this->threeVoters())->getTeamRanking('Team Test 1');

        // Team Test 1 = Alice + Chloé
        $this->assertEqualsWithDelta(9.0, $ranking['TST']['averageScore'], 0.01);
        $this->assertSame(2, $ranking['TST']['totalVotes']);
        $this->assertEqualsWithDelta(4.0, $ranking['DUM']['averageScore'], 0.01);
        $this->assertSame(2, $ranking['DUM']['totalVotes']);
    }

    public function testHarshestAndGenerousVoters(): void
    {
        $service = $this->createService($this->threeVoters());

        // Moyennes : Alice 6.5, Bob 7.5, Chloé 6.5 → Bob le plus généreux
        $generous = $service->getGenerousVoter();
        $this->assertNotNull($generous);
        $this->assertSame('Bob', $generous['pseudo']);

        $harshest = $service->getHarshestVoter('Team Test 2');
        $this->assertNotNull($harshest);
        $this->assertSame('Bob', $harshest['pseudo']);
    }

    public function testFunStatsWithoutVotesReturnNull(): void
    {
        $service = $this->createService();

        $this->assertNull($service->getHarshestVoter());
        $this->assertNull($service->getGenerousVoter());
        $this->assertNull($service->getMostDivisiveCountry());
        $this->assertNull($service->getMostConsensualCountry());
    }

    public function testDeleteUser(): void
    {
        $this->assertTrue($this->createService($this->threeVoters())->deleteUser('usr_2'));

        $votes = $this->createService()->getAllVotes();
        $this->assertArrayNotHasKey('usr_2', $votes);
        $this->assertCount(2, $votes);
    }

    public function testDeleteUnknownUserThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService($this->threeVoters())->deleteUser('usr_inconnu');
    }

    public function testUpdateUser(): void
    {
        $this->assertTrue($this->createService($this->threeVoters())->updateUser('usr_1', 'Alicia', 'Team Test 2'));

        $user = $this->createService()->getUserByUserId('usr_1');
        $this->assertNotNull($user);
        $this->assertSame('Alicia', $user['userData']['pseudo']);
        $this->assertSame('Team Test 2', $user['userData']['team']);
        $this->assertSame(['TST' => 8, 'DUM' => 5], $user['userData']['scores']);
    }

    public function testUpdateUserWithTakenPseudoThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService($this->threeVoters())->updateUser('usr_1', 'Bob', 'Team Test 1');
    }

    public function testConcurrentRequestsDoNotLoseVotes(): void
    {
        // Deux requêtes chargent les votes avant que l'une ou l'autre n'écrive
        $requestA = $this->createService($this->threeVoters());
        $requestB = $this->createService();
        $requestA->getAllVotes();
        $requestB->getAllVotes();

        $requestA->saveUserVotes('Alice', 'Team Test 1', ['TST' => 1], 'usr_1');
        $requestB->saveUserVotes('Bob', 'Team Test 2', ['TST' => 2], 'usr_2');
        $requestA->saveUserVotes('David', 'Team Test 1', []);

        $votes = $this->createService()->getAllVotes();
        $this->assertCount(4, $votes);
        $this->assertSame(1, $votes['usr_1']['scores']['TST']);
        $this->assertSame(2, $votes['usr_2']['scores']['TST']);
    }

    public function testFailedUpdateDoesNotWriteAnything(): void
    {
        $service = $this->createService($this->threeVoters());
        $before = file_get_contents($this->votesFilePath);

        try {
            $service->updateUser('usr_1', 'Bob', 'Team Test 1');
            $this->fail('Une exception était attendue');
        } catch (\InvalidArgumentException) {
        }

        $this->assertSame($before, file_get_contents($this->votesFilePath));
        $this->assertSame([], glob($this->projectDir . '/var/storage/*.tmp'));
    }

    public function testResetVotes(): void
    {
        $this->assertTrue($this->createService($this->threeVoters())->resetVotes());

        $this->assertSame([], $this->createService()->getAllVotes());
    }

    public function testAgeStatsWithoutAgesReturnNull(): void
    {
        $service = $this->createService($this->threeVoters());

        $this->assertNull($service->getYoungestLoverVoter());
        $this->assertNull($service->getOldestLoverVoter());
    }

    public function testAgeStats(): void
    {
        file_put_contents($this->projectDir . '/config/data/test.json', json_encode([
            'edition' => 'Test Edition',
            'teams' => ['Team Test 1'],
            'performances' => [
                'AAA' => ['name' => 'A', 'flagType' => 'emoji', 'flag' => '', 'metadata' => ['age' => 18]],
                'BBB' => ['name' => 'B', 'flagType' => 'emoji', 'flag' => '', 'metadata' => ['age' => 22]],
                'CCC' => ['name' => 'C', 'flagType' => 'emoji', 'flag' => '', 'metadata' => ['age' => 28]],
            ],
        ]));

        $service = $this->createService([
            'usr_1' => ['pseudo' => 'Jeunot', 'team' => 'Team Test 1', 'scores' => ['AAA' => 10, 'BBB' => 5, 'CCC' => 1]],
            'usr_2' => ['pseudo' => 'Neutre', 'team' => 'Team Test 1', 'scores' => ['AAA' => 5, 'BBB' => 5, 'CCC' => 5]],
            'usr_3' => ['pseudo' => 'Mamie', 'team' => 'Team Test 1', 'scores' => ['AAA' => 1, 'BBB' => 5, 'CCC' => 10]],
            'usr_4' => ['pseudo' => 'Partiel', 'team' => 'Team Test 1', 'scores' => ['AAA' => 10]],
        ]);

        $young = $service->getYoungestLoverVoter();
        $this->assertSame('Jeunot', $young['pseudo'] ?? null);
        $this->assertEqualsWithDelta((180 + 110 + 28) / 16, $young['weightedAge'], 0.001);

        $this->assertSame('Mamie', $service->getOldestLoverVoter()['pseudo'] ?? null);
    }
}
