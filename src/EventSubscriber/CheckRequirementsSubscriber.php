<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\EventSubscriber;

use MongoDB\Driver\Exception\ConnectionException;
use MongoDB\Driver\Exception\RuntimeException as MongoDBRuntimeException;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleErrorEvent;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * This application uses MongoDB to store its information. This subscriber
 * replaces the raw driver errors with an actionable message when the database
 * cannot be reached.
 */
final readonly class CheckRequirementsSubscriber implements EventSubscriberInterface
{
    private const HELP = 'MongoDB is not reachable. Start the MongoDB server and check the MONGODB_URI environment variable.';

    public static function getSubscribedEvents(): array
    {
        return [
            // Errors are one of the events defined by the Console.
            // See https://symfony.com/doc/current/components/console/events.html
            ConsoleEvents::ERROR => 'handleConsoleError',
            // See: https://symfony.com/doc/current/components/http_kernel.html#component-http-kernel-event-table
            KernelEvents::EXCEPTION => 'handleKernelException',
        ];
    }

    public function handleConsoleError(ConsoleErrorEvent $event): void
    {
        if (!$this->isMongoDBUnavailable($event->getError())) {
            return;
        }

        $io = new SymfonyStyle($event->getInput(), $event->getOutput());
        $io->error(self::HELP);
    }

    public function handleKernelException(ExceptionEvent $event): void
    {
        if (!$this->isMongoDBUnavailable($event->getThrowable())) {
            return;
        }

        $event->setThrowable(new \RuntimeException(self::HELP, 0, $event->getThrowable()));
    }

    private function isMongoDBUnavailable(\Throwable $throwable): bool
    {
        for ($exception = $throwable; null !== $exception; $exception = $exception->getPrevious()) {
            if ($exception instanceof ConnectionException || $exception instanceof MongoDBRuntimeException) {
                return true;
            }
        }

        return false;
    }
}
