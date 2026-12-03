<?php

namespace Tests\Unit;

use App\Models\Buku;
use App\Models\User;
use App\Policies\BukuPolicy;
use PHPUnit\Framework\TestCase;

class BukuPolicyTest extends TestCase
{
    public function test_only_the_owner_can_update_or_delete_a_buku(): void
    {
        $owner = new User;
        $owner->id = 10;

        $otherUser = new User;
        $otherUser->id = 20;

        $buku = new Buku;
        $buku->user_id = $owner->id;

        $policy = new BukuPolicy;

        self::assertTrue($policy->update($owner, $buku));
        self::assertTrue($policy->delete($owner, $buku));
        self::assertFalse($policy->update($otherUser, $buku));
        self::assertFalse($policy->delete($otherUser, $buku));
    }
}
