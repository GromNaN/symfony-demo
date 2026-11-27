<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests;

use App\Kernel;
use Doctrine\ODM\MongoDB\DocumentManager;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/**
 * Rebuilds the test database before every test.
 *
 * MongoDB does not roll back the documents written by a test. Deleting the
 * documents and loading the fixtures again gives every test the same starting
 * state. The collections are created once per test run with the schema manager
 * so they carry their indexes and encryption options.
 */
final class ResetMongoDatabaseExtension implements Extension, PreparationStartedSubscriber
{
    private static ?Kernel $kernel = null;
    private static bool $databaseInitialized = false;

    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber($this);
    }

    public function notify(PreparationStarted $event): void
    {
        if (null === self::$kernel) {
            self::$kernel = new Kernel('test', true);
            self::$kernel->boot();
        }

        $registry = self::$kernel->getContainer()->get('doctrine_mongodb');
        $documentManager = $registry->getManager();

        if (!$documentManager instanceof DocumentManager) {
            throw new \RuntimeException('The default manager of doctrine_mongodb is not a DocumentManager.');
        }

        $database = $_SERVER['MONGODB_DB'] ?? 'symfony_demo_test';
        $documentManager->clear();

        // Creating and dropping encrypted collections on every test exhausts
        // the open file limit of the MongoDB server. The schema is created
        // once per test run, then each test only deletes the documents.
        if (!self::$databaseInitialized) {
            $documentManager->getClient()->dropDatabase($database);
            $documentManager->getSchemaManager()->createCollections();
            self::$databaseInitialized = true;
        }

        // Reset the identifier counters so the fixtures get the same ids in
        // every test.
        $documentManager->getClient()
            ->selectCollection($database, 'doctrine_increment_ids')
            ->deleteMany([]);

        $application = new Application(self::$kernel);
        $application->setAutoExit(false);
        $exitCode = $application->run(new ArrayInput([
            'command' => 'doctrine:mongodb:fixtures:load',
            '--purge-with-delete' => true,
            '--no-interaction' => true,
        ]), new NullOutput());

        if (0 !== $exitCode) {
            throw new \RuntimeException(\sprintf('The fixtures could not be loaded, exit code %d.', $exitCode));
        }
    }
}
