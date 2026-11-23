<?php

namespace Base\Restaurant\Tests\Kernel;

use Base\Admin\AdminBundle;
use Base\Database\Repository\Repositories;
use Base\Marketplace\MarketplaceBundle;
use Base\Restaurant\Entity\Reservation;
use Base\Restaurant\RestaurantBundle;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/restaurant 3.1 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), the restaurant on omnipack/marketplace and the core alone, on omnibridge/eloquent
 * and SQLite (Base\Testing\PackageKernel). Its entities are discovered, omnibridge:schema:create makes their tables,
 * a reservation is written and read back through its repository, and its #[PreUpdate] touch() - a Base\Mapping
 * lifecycle callback - stamps it on Eloquent too. Where omnisense/omnifood is installed, the platforms' Receiver
 * builds without Doctrine's registry (its nullable `doctrine` argument). The seller (marketplace's MerchantInterface)
 * is bound by Fixtures\SellerTargetBundle: a Doctrine-free site has no setting for it yet.
 */
final class WithoutDoctrineTest extends TestCase
{
    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheRestaurantRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        // Doctrine, and marketplace's suggested gateways and carriers, whose bundles a site registers with them.
        WithoutPackages::install([...WithoutPackages::DOCTRINE, 'Omnitrade\\', 'Omnibus\\']);
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $bundles = [AdminBundle::class, \Omnistate\Bridge\Symfony\OmnistateBundle::class, MarketplaceBundle::class];
        $omnifood = class_exists('Omnifood\\Bridge\\Symfony\\OmnifoodBundle');
        if ($omnifood) {
            $bundles[] = 'Omnifood\\Bridge\\Symfony\\OmnifoodBundle';
        }
        array_push($bundles, RestaurantBundle::class, Fixtures\SellerTargetBundle::class);
        $kernel = new PackageKernel($bundles, ['framework' => ['http_client' => true]], name: 'restaurant-without-doctrine');
        $kernel->clean();
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));

        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach (['restaurant_reservation', 'restaurant_session', 'restaurant_ticket'] as $table) {
            self::assertContains($table, $tables, $table.' made by omnibridge:schema:create');
        }

        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $reservation = new Reservation(new \DateTimeImmutable('+1 day 20:00'), 4, 'Without Doctrine');
        $unitOfWork->persist($reservation);
        $unitOfWork->flush();
        $id = $reservation->getId();

        // An old stamp, then a change: the #[PreUpdate] callback stamps it again when the flush writes the change.
        $long = new \DateTimeImmutable('2001-01-01 00:00:00', new \DateTimeZone('UTC'));
        (new \ReflectionProperty(Reservation::class, 'updatedAt'))->setValue($reservation, $long);
        $reservation->setNotes('By the window');
        $unitOfWork->flush();
        $unitOfWork->clear();

        $read = $container->get(Repositories::class)->of(Reservation::class)->find($id);
        self::assertInstanceOf(Reservation::class, $read);
        self::assertSame('By the window', $read->getNotes());
        self::assertGreaterThan($long, $read->getUpdatedAt(), 'touch() ran on Eloquent: the stamp is the flush\'s');

        if ($omnifood) {
            self::assertInstanceOf(\Base\Restaurant\Omnifood\Receiver::class, $container->get('test.service_container')->get(\Base\Restaurant\Omnifood\Receiver::class), 'the Receiver without Doctrine\'s registry');
        }

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
