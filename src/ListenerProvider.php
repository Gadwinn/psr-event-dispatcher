<?php

declare(strict_types=1);

namespace G\EventDispatcher;

use Closure;
use Psr\EventDispatcher\ListenerProviderInterface;

class ListenerProvider implements ListenerProviderInterface
{
    /**
     * Listeners by event class (lowercase, no leading backslash), then by priority.
     *
     * @var array<string,array<int,array<int,callable>>>
     */
    protected array $listeners = [];

    /**
     * @return iterable<callable>
     */
    public function getListenersForEvent(object $event): iterable
    {
        $eventTypes = [
            $event::class,
            ...array_values(class_parents($event)),
            ...array_values(class_implements($event)),
        ];

        $collected = [];

        foreach ($eventTypes as $type) {
            foreach ($this->listeners[self::key($type)] ?? [] as $priority => $listeners) {
                foreach ($listeners as $listener) {
                    $collected[$priority][] = $listener;
                }
            }
        }

        ksort($collected);

        $finalListeners = [];

        foreach ($collected as $listeners) {
            foreach ($listeners as $listener) {
                $finalListeners[] = $listener;
            }
        }

        return $finalListeners;
    }

    /**
     * @param string $eventName Event name
     * @param callable $listener Listener
     * @param int $priority Priority, lower number is higher priority
     *
     * @return void
     */
    public function addListener(string $eventName, callable $listener, int $priority = 0): void
    {
        $this->listeners[self::key($eventName)][$priority][] = $listener;
    }

    /**
     * @param string $eventName Event name
     * @param callable $listener Listener
     * @param int $priority Priority
     *
     * @return void
     */
    public function removeListener(string $eventName, callable $listener, int $priority = 0): void
    {
        $key = self::key($eventName);

        foreach ($this->listeners[$key][$priority] ?? [] as $index => $value) {
            if (self::isSame($value, $listener)) {
                unset($this->listeners[$key][$priority][$index]);
            }
        }
    }

    /**
     * PHP ignores the case and the leading backslash of a class name: a listener
     * must not be silently ignored because of them.
     */
    private static function key(string $eventName): string
    {
        return strtolower(ltrim($eventName, '\\'));
    }

    /**
     * "$object->method(...)" creates a new Closure each time: PHP only considers
     * two of them equal (==) when they stand for the same method of the same object.
     */
    private static function isSame(callable $a, callable $b): bool
    {
        return $a === $b || ($a instanceof Closure && $b instanceof Closure && $a == $b);
    }
}
