<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Gate;

class PermissionTest extends TestCase
{
    public function test_guest_is_denied(): void
    {
        $this->assertFalse(Gate::forUser(null)->allows('bom.create'));
    }

    public function test_policy_registered_for_project(): void
    {
        $user = (object) ['id' => 1];
        $draft = new BomProject(['status' => BomProject::DRAFT]);
        $released = new BomProject(['status' => BomProject::RELEASED]);

        $this->assertTrue(Gate::forUser($user)->allows('update', $draft));
        $this->assertFalse(Gate::forUser($user)->allows('update', $released));
    }
}
