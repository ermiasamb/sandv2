<?php

namespace Tests\Unit;

use App\Domain\Identity\Roles;
use PHPUnit\Framework\TestCase;

class RolesTest extends TestCase
{
    public function test_staff_and_client_roles_are_disjoint(): void
    {
        $this->assertSame([], array_values(array_intersect(Roles::STAFF, Roles::CLIENT)));
        $this->assertContains(Roles::ADMIN, Roles::STAFF);
        $this->assertContains(Roles::CLIENT_MANAGER, Roles::CLIENT);
    }
}
