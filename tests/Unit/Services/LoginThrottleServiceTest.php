<?php

namespace Tests\Unit\Services;

use App\Domain\Contracts\LoginAttemptRepositoryInterface;
use App\Services\LoginThrottleService;
use PHPUnit\Framework\TestCase;

class LoginThrottleServiceTest extends TestCase
{
    private InMemoryLoginAttempts $repo;
    private LoginThrottleService $service;

    protected function setUp(): void
    {
        $this->repo    = new InMemoryLoginAttempts();
        $this->service = new LoginThrottleService($this->repo);
    }

    public function testAllowsUpToTheUsernameLimitAndRejectsTheNext(): void
    {
        for ($i = 0; $i < LoginThrottleService::MAX_PER_USERNAME; $i++) {
            $this->assertTrue($this->service->attempt('admin', '10.0.0.' . $i));
        }

        $this->assertFalse($this->service->attempt('admin', '10.0.0.99'));
    }

    public function testRejectedAttemptsDoNotKeepTheLockAlive(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->service->attempt('admin', '10.0.0.1');
        }

        $this->assertSame(LoginThrottleService::MAX_PER_USERNAME, $this->repo->rowCount());
    }

    public function testUsernameIsNormalizedBeforeCounting(): void
    {
        $variants = ['admin', ' Admin ', 'ADMIN', 'admin', 'Admin'];
        foreach ($variants as $i => $variant) {
            $this->assertTrue($this->service->attempt($variant, '10.0.0.' . $i));
        }

        $this->assertFalse($this->service->attempt('aDmIn', '10.0.0.50'));
    }

    public function testIpLimitAppliesAcrossUsernames(): void
    {
        for ($i = 0; $i < LoginThrottleService::MAX_PER_IP; $i++) {
            $this->assertTrue($this->service->attempt('user' . $i, '10.0.0.1'));
        }

        $this->assertFalse($this->service->attempt('otro', '10.0.0.1'));
        $this->assertTrue($this->service->attempt('otro', '10.0.0.2'));
    }

    public function testAttemptUsesThe900SecondWindowForPurgeAndCounts(): void
    {
        $repo = $this->createMock(LoginAttemptRepositoryInterface::class);
        $repo->expects($this->once())->method('purgeOlderThan')->with(900);
        $repo->expects($this->once())->method('recordAttempt')
            ->with('admin', '10.0.0.1')
            ->willReturn(1);
        $repo->expects($this->once())->method('countByUsername')
            ->with('admin', 900)
            ->willReturn(1);
        $repo->expects($this->once())->method('countByIp')
            ->with('10.0.0.1', 900)
            ->willReturn(1);
        $repo->expects($this->never())->method('deleteById');

        $this->assertTrue((new LoginThrottleService($repo))->attempt('admin', '10.0.0.1'));
    }

    public function testResetClearsOnlyThatUsername(): void
    {
        for ($i = 0; $i < LoginThrottleService::MAX_PER_USERNAME; $i++) {
            $this->service->attempt('admin', '10.0.0.1');
        }
        $this->service->attempt('maria', '10.0.0.2');

        $this->service->reset(' ADMIN ');

        $this->assertTrue($this->service->attempt('admin', '10.0.0.1'));
        $this->assertSame(2, $this->repo->rowsFor('maria') + $this->repo->rowsFor('admin'));
    }
}

class InMemoryLoginAttempts implements LoginAttemptRepositoryInterface
{
    /** @var array<int, array{username: string, ip: string}> */
    private array $rows = [];
    private int $nextId = 1;

    public function recordAttempt(string $username, string $ip): int
    {
        $this->rows[$this->nextId] = ['username' => $username, 'ip' => $ip];
        return $this->nextId++;
    }

    public function deleteById(int $id): void
    {
        unset($this->rows[$id]);
    }

    public function countByUsername(string $username, int $windowSeconds): int
    {
        return $this->rowsFor($username);
    }

    public function countByIp(string $ip, int $windowSeconds): int
    {
        return count(array_filter($this->rows, fn(array $r) => $r['ip'] === $ip));
    }

    public function clearForUsername(string $username): void
    {
        $this->rows = array_filter($this->rows, fn(array $r) => $r['username'] !== $username);
    }

    public function purgeOlderThan(int $windowSeconds): void
    {
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }

    public function rowsFor(string $username): int
    {
        return count(array_filter($this->rows, fn(array $r) => $r['username'] === $username));
    }
}
