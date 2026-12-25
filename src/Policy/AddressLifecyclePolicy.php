<?php

declare(strict_types=1);

namespace App\Addressing\Policy;

/**
 * Lifecycle guard for address.
 *
 * The policy is intentionally framework-free: entities/services can call it
 * without introducing cross-component Doctrine dependencies.
 */
final class AddressLifecyclePolicy
{
    /** @var array<string, list<string>> */
    private const array TRANSITIONS = [
        'draft' => ['candidate', 'validated', 'rejected'],
        'candidate' => ['validated', 'rejected', 'superseded'],
        'validated' => ['primary', 'deprecated', 'superseded'],
        'primary' => ['validated', 'deprecated', 'superseded'],
        'rejected' => ['candidate'],
        'deprecated' => ['superseded', 'archived'],
        'superseded' => ['archived'],
        'archived' => [],
    ];

    /**
     * Determines whether the normalized lifecycle state may move to the requested target state.
     */
    public function canTransition(string $from, string $to): bool
    {
        $from = $this->normalize($from);
        $to = $this->normalize($to);

        if (!isset(self::TRANSITIONS[$from])) {
            return false;
        }

        if ($from === $to) {
            return true;
        }

        return \in_array($to, self::TRANSITIONS[$from], true);
    }

    /**
     * Enforces the lifecycle transition contract and rejects transitions outside the allowed state graph.
     */
    public function assertCanTransition(string $from, string $to): void
    {
        if (!$this->canTransition($from, $to)) {
            throw new \DomainException(sprintf('Invalid address lifecycle transition from "%s" to "%s".', $from, $to));
        }
    }

    /**
     * Returns the normalized lifecycle states that can directly follow the current state.
     *
     * @return list<string>
     */
    public function allowedNextStatuses(string $from): array
    {
        return self::TRANSITIONS[$this->normalize($from)] ?? [];
    }

    private function normalize(string $status): string
    {
        return strtolower(trim($status));
    }
}
