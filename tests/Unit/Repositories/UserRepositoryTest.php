<?php

namespace Tests\Unit\Repositories;

use App\Repositories\UserRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class UserRepositoryTest extends TestCase
{
    public function test_findByUsername_uses_deterministic_id_order(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects($this->once())->method('execute');
        $statement->expects($this->once())->method('fetch')->with(PDO::FETCH_ASSOC)->willReturn(false);

        $connection = $this->createMock(PDO::class);
        $connection->expects($this->once())
            ->method('prepare')
            ->with($this->stringContains('ORDER BY ID ASC'))
            ->willReturn($statement);

        $this->assertNull((new UserRepository($connection))->findByUsername('jdoe'));
    }
}
