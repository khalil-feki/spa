<?php

namespace App\Tests;

use App\Entity\Booking;
use App\Entity\Etablissement;
use App\Entity\OpeningHours;
use App\Entity\Service;
use App\Entity\ServiceCategory;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class BookingConcurrencyIntegrationTest extends KernelTestCase
{
    public function testConcurrentReservationsCannotClaimTheSameEmployeeSlot(): void
    {
        if (!str_starts_with((string) ($_SERVER['DATABASE_URL'] ?? ''), 'mysql://')) {
            self::markTestSkipped('Run this integration test with phpunit.mysql.xml against the isolated MySQL test database.');
        }

        self::bootKernel();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $slot = (new \DateTimeImmutable('tomorrow'))->setTime(9, 0);
        $establishment = (new Etablissement())->setName('Concurrency test location');
        $category = (new ServiceCategory())->setName('Concurrency test category');
        $service = (new Service())
            ->setCategory($category)
            ->setName('Concurrency test treatment')
            ->setPrice('1.000')
            ->setDurationMinutes(60);
        $employee = (new User())
            ->setEmail('booking-test-'.bin2hex(random_bytes(6)).'@example.invalid')
            ->setFullName('Concurrency test employee')
            ->setRoles(['ROLE_EMPLOYEE'])
            ->setPassword('test-hash')
            ->addEstablishment($establishment);
        $hours = (new OpeningHours())
            ->setEtablissement($establishment)
            ->setDayOfWeek((int) $slot->format('N'))
            ->setOpensAt('09:00')
            ->setClosesAt('19:00');
        foreach ([$establishment, $category, $service, $employee, $hours] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();

        $temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'spa-booking-race-'.bin2hex(random_bytes(6));
        mkdir($temporaryDirectory);
        $startFile = $temporaryDirectory.DIRECTORY_SEPARATOR.'start';
        $readyFiles = [$temporaryDirectory.DIRECTORY_SEPARATOR.'ready-a', $temporaryDirectory.DIRECTORY_SEPARATOR.'ready-b'];
        $processes = [];

        try {
            foreach ($readyFiles as $index => $readyFile) {
                $command = [
                    PHP_BINARY,
                    dirname(__DIR__).DIRECTORY_SEPARATOR.'tests'.DIRECTORY_SEPARATOR.'BookingReservationWorker.php',
                    (string) $establishment->getId(),
                    (string) $service->getId(),
                    (string) $employee->getId(),
                    $slot->format('Y-m-d H:i:s'),
                    $readyFile,
                    $startFile,
                ];
                $environment = getenv();
                $environment['APP_ENV'] = 'test';
                $environment['DATABASE_URL'] = (string) ($_SERVER['DATABASE_URL'] ?? getenv('DATABASE_URL'));
                $processes[$index] = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__), $environment);
                self::assertIsResource($processes[$index], 'Could not start a MySQL concurrency worker.');
                fclose($pipes[0]);
                $processes[$index.'_pipes'] = $pipes;
            }

            $deadline = microtime(true) + 15;
            while ((!file_exists($readyFiles[0]) || !file_exists($readyFiles[1])) && microtime(true) < $deadline) {
                usleep(10000);
            }
            foreach ([0, 1] as $index) {
                if (!file_exists($readyFiles[$index])) {
                    $pipes = $processes[$index.'_pipes'];
                    stream_set_blocking($pipes[1], false);
                    stream_set_blocking($pipes[2], false);
                    $output = trim(stream_get_contents($pipes[1]).stream_get_contents($pipes[2]));
                    $status = proc_get_status($processes[$index]);
                    self::fail(sprintf(
                        'Reservation worker %d did not reach the barrier (running: %s, exit code: %d). %s',
                        $index + 1,
                        $status['running'] ? 'yes' : 'no',
                        $status['exitcode'],
                        $output,
                    ));
                }
            }
            self::assertFileExists($readyFiles[0]);
            self::assertFileExists($readyFiles[1]);
            file_put_contents($startFile, 'start');

            $outcomes = [];
            foreach ([0, 1] as $index) {
                $pipes = $processes[$index.'_pipes'];
                $outcomes[] = stream_get_contents($pipes[1]);
                $errors = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                self::assertSame(0, proc_close($processes[$index]), $errors);
            }

            sort($outcomes);
            self::assertSame(['accepted', 'rejected'], $outcomes);
            self::assertCount(1, $entityManager->getRepository(Booking::class)->findBy(['employee' => $employee, 'slotStart' => $slot]));
        } finally {
            foreach ([0, 1] as $index) {
                if (isset($processes[$index]) && is_resource($processes[$index])) {
                    proc_terminate($processes[$index]);
                    proc_close($processes[$index]);
                }
            }
            $entityManager->createQuery('DELETE FROM App\Entity\Booking b WHERE b.employee = :employee')->setParameter('employee', $employee)->execute();
            $entityManager->remove($hours);
            $entityManager->remove($employee);
            $entityManager->remove($service);
            $entityManager->remove($category);
            $entityManager->remove($establishment);
            $entityManager->flush();
            foreach (glob($temporaryDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($temporaryDirectory);
        }
    }
}
