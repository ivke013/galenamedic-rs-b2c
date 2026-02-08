<?php

namespace Modules\UserManager\Tests\Unit;

use Modules\UserManager\App\Enums\UserStatus;
use Tests\TestCase;

class UserStatusTest extends TestCase
{
    public function test_active_label(): void
    {
        $this->assertEquals(__('usermanager::usermanager.status_active'), UserStatus::Active->label());
    }

    public function test_disabled_label(): void
    {
        $this->assertEquals(__('usermanager::usermanager.status_disabled'), UserStatus::Disabled->label());
    }

    public function test_banned_label(): void
    {
        $this->assertEquals(__('usermanager::usermanager.status_banned'), UserStatus::Banned->label());
    }

    public function test_active_badge_class(): void
    {
        $this->assertEquals('badge-light-success', UserStatus::Active->badgeClass());
    }

    public function test_disabled_badge_class(): void
    {
        $this->assertEquals('badge-light-warning', UserStatus::Disabled->badgeClass());
    }

    public function test_banned_badge_class(): void
    {
        $this->assertEquals('badge-light-danger', UserStatus::Banned->badgeClass());
    }

    public function test_from_value_active(): void
    {
        $this->assertEquals(UserStatus::Active, UserStatus::fromValue(1));
    }

    public function test_from_value_disabled(): void
    {
        $this->assertEquals(UserStatus::Disabled, UserStatus::fromValue(2));
    }

    public function test_from_value_banned(): void
    {
        $this->assertEquals(UserStatus::Banned, UserStatus::fromValue(3));
    }

    public function test_from_value_null_returns_active(): void
    {
        $this->assertEquals(UserStatus::Active, UserStatus::fromValue(null));
    }
}
