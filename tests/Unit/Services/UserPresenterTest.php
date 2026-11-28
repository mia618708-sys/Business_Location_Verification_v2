<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\UserPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPresenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_never_exposes_credentials_or_tokens(): void
    {
        $user = User::factory()->admin()->create();

        $payload = app(UserPresenter::class)->detail($user);

        $this->assertArrayNotHasKey('password', $payload);
        $this->assertArrayNotHasKey('remember_token', $payload);
        $this->assertArrayNotHasKey('tokens', $payload);
        $this->assertSame('Administrator', $payload['role_label']);
        $this->assertContains('users.manage', $payload['permissions']);
    }
}
