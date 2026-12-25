<?php

declare(strict_types=1);

namespace Tests\Policy;

use App\Addressing\Policy\AddressLifecyclePolicy;
use PHPUnit\Framework\TestCase;

final class AddressLifecyclePolicyTest extends TestCase
{
    public function testKnownStatesNormalizeAndAllowOnlyListedMoves(): void
    {
        $policy = new AddressLifecyclePolicy();

        self::assertTrue($policy->canTransition(' Draft ', 'CANDIDATE'));
        self::assertTrue($policy->canTransition('primary', 'validated'));
        self::assertTrue($policy->canTransition('archived', 'archived'));
        self::assertFalse($policy->canTransition('archived', 'draft'));
        self::assertSame(['candidate'], $policy->allowedNextStatuses(' rejected '));
    }

    public function testUnknownStateIsNotALifecycleIdentity(): void
    {
        $policy = new AddressLifecyclePolicy();

        self::assertFalse($policy->canTransition('no-such', 'no-such'));
        self::assertFalse($policy->canTransition('no-such', 'draft'));
        self::assertSame([], $policy->allowedNextStatuses('no-such'));

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Invalid address lifecycle transition from "no-such" to "no-such".');
        $policy->assertCanTransition('no-such', 'no-such');
    }
}
