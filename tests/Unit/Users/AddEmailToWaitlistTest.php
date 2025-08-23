<?php

declare(strict_types=1);

namespace Tests\Unit\Users;

use App\Domain\Users\Application\UseCases\AddEmailToWaitlist;
use App\Domain\Users\Domain\Repositories\WaitlistRepository;
use Mockery\MockInterface;
use Tests\TestCase;

class AddEmailToWaitlistTest extends TestCase
{
    public function test_handle_delegates_to_repository(): void
    {
        $this->mock(WaitlistRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('add')->once()->with('jane@example.com', ['source' => 'unit']);
        });

        $useCase = app(AddEmailToWaitlist::class);
        $useCase->handle('jane@example.com', ['source' => 'unit']);

        $this->assertTrue(true);
    }
}
