<?php

namespace App\Domain\Contracts;

interface LoginAttemptRepositoryInterface
{
    public function recordAttempt(string $username, string $ip): int;

    public function deleteById(int $id): void;

    public function countByUsername(string $username, int $windowSeconds): int;

    public function countByIp(string $ip, int $windowSeconds): int;

    public function clearForUsername(string $username): void;

    public function purgeOlderThan(int $windowSeconds): void;
}
