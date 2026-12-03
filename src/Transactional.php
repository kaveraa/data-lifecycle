<?php

declare(strict_types=1);

namespace Kaveraa\DataLifecycle;

/**
 * Optional for a driver: the writes of one batch run in one transaction, and
 * the events go out only after the commit.
 */
interface Transactional
{
    /**
     * @param callable(): void $writes
     */
    public function transaction(Policy $policy, callable $writes): void;
}
