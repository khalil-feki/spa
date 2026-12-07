<?php

use App\Entity\Booking;
use App\Entity\Etablissement;
use App\Entity\Service;
use App\Entity\User;
use App\Kernel;
use App\Service\AvailabilityService;
use App\Service\BookingReservationService;

require dirname(__DIR__).'/vendor/autoload.php';

[$script, $establishmentId, $serviceId, $employeeId, $slotValue, $readyFile, $startFile] = $argv;
$kernel = new Kernel('test', false);
$kernel->boot();
$entityManager = $kernel->getContainer()->get('doctrine')->getManager();
$establishment = $entityManager->find(Etablissement::class, (int) $establishmentId);
$service = $entityManager->find(Service::class, (int) $serviceId);
$employee = $entityManager->find(User::class, (int) $employeeId);
if (!$establishment || !$service || !$employee) {
    fwrite(STDERR, 'Concurrency worker fixtures are missing.');
    exit(2);
}

file_put_contents($readyFile, 'ready');
$deadline = microtime(true) + 15;
while (!file_exists($startFile) && microtime(true) < $deadline) {
    usleep(10000);
}
if (!file_exists($startFile)) {
    fwrite(STDERR, 'Concurrency test start barrier timed out.');
    exit(2);
}

$slot = new DateTimeImmutable($slotValue);
$booking = (new Booking())
    ->setEtablissement($establishment)
    ->setService($service)
    ->setEmployee($employee)
    ->setGuestName('Concurrency test')
    ->setGuestPhone('00000000')
    ->setSlotStart($slot)
    ->setSlotEnd($slot->modify('+'.$service->getDurationMinutes().' minutes'));

try {
    $availability = new AvailabilityService(
        $entityManager->getRepository(Booking::class),
        $entityManager->getRepository(App\Entity\OpeningHours::class),
        $entityManager->getRepository(App\Entity\Closure::class),
    );
    (new BookingReservationService($entityManager, $availability))->reserve($booking);
    echo 'accepted';
} catch (DomainException) {
    echo 'rejected';
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage());
    exit(2);
} finally {
    $kernel->shutdown();
}
