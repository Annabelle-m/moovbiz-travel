<?php

namespace App\Tests\Functional;

use App\Account\Entity\Company;
use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** End-to-end flows against the dedicated `_test` database, rebuilt for every test. */
final class ApplicationFlowTest extends WebTestCase
{
    private const PASSWORD = 'Voyage-Solide-2026!';

    private KernelBrowser $client;
    private User $admin;
    private User $consultant;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $em = $this->em();
        self::assertStringEndsWith('_test', (string) $em->getConnection()->getDatabase());

        $schema = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);

        $company = (new Company())->setNameCompany('ACME')->setAddress('1 rue A')->setZipCode('75000')
            ->setCity('Paris')->setEmail('acme@example.test')->setPhone('0100000000');
        $em->persist($company);
        $this->admin = $this->user('admin@example.test', ['ROLE_ADMIN'], $company);
        $this->consultant = $this->user('consultant@example.test', ['ROLE_CONSULTANT'], $company)
            ->setReferentAdmin($this->admin);
        $em->flush();
    }

    public function testEveryPageRenders(): void
    {
        foreach (['/', '/login', '/register', '/forgot-password'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }

        $pages = ['/profile/', '/profile/edit', '/booking/home', '/booking/request', '/booking/list'];
        $this->client->loginUser($this->consultant);
        foreach ([...$pages, '/consultant/dashboard'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }

        $id = $this->consultant->getId();
        $this->client->loginUser($this->admin);
        foreach ([...$pages, '/admin/dashboard', '/admin/budget', '/admin/user/', '/admin/user/list', '/admin/user/new',
            "/admin/user/$id", "/admin/user/$id/edit", "/admin/user/$id/delete",
            '/admin/bookings/pending', '/admin/bookings/company'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testBookingFromSearchToApprovalAndCancellation(): void
    {
        $this->client->loginUser($this->consultant);
        $this->client->request('GET', '/booking/request');
        $crawler = $this->client->submitForm('Rechercher', [
            'departureCity' => 'Paris', 'arrivalCity' => 'Rome',
            'departureDate' => date('Y-m-d', strtotime('+10 days')), 'returnDate' => date('Y-m-d', strtotime('+12 days')),
        ]);
        self::assertResponseIsSuccessful();

        // What the page script fills in; the price is deliberately forged.
        $form = $crawler->filter('#booking-form')->form();
        $values = $form->getPhpValues();
        $values = array_merge($values, [
            'outboundAirline' => 'Air Demo', 'outboundFlightNumber' => 'AD101', 'departureTime' => '10:00', 'arrivalTime' => '11:00',
            'inboundAirline' => 'SkyFly', 'inboundFlightNumber' => 'SF101', 'returnTime' => '21:00', 'arrivalReturnTime' => '22:00',
            'amount' => '1',
        ]);
        $this->client->request('POST', '/booking/selection', $values);
        self::assertEmailCount(2); // traveller + referent

        $booking = $this->lastBooking();
        self::assertSame(245.0, (float) $booking->getAmount());
        self::assertSame(Status::PENDING, $booking->getStatus());
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/booking/' . $booking->getId() . '/confirmation');
        $this->client->submitForm('Accepter la réservation');
        self::assertEmailCount(1);
        self::assertSame(Status::APPROVED, $this->lastBooking()->getStatus());

        $this->client->request('GET', '/booking/' . $booking->getId() . '/delete'); // link used by the admin list
        $this->client->submitForm('Annuler la réservation');
        self::assertSame(Status::CANCELLED, $this->lastBooking()->getStatus());
    }

    public function testBookingOverTheRemainingBudgetIsRefused(): void
    {
        // 300 € allocated: the first trip (120 €) fits, the second (120 €) too, the third does not.
        $this->em()->find(User::class, $this->consultant->getId())->setBudget(300);
        $this->em()->flush();
        $this->client->loginUser($this->consultant);

        $this->select('+10 days');
        $this->select('+11 days');
        self::assertSame(2, $this->bookingCount());
        $this->select('+12 days');
        self::assertResponseRedirects('/booking/request');
        self::assertSame(2, $this->bookingCount());

        // A cancelled trip gives its amount back.
        $this->lastBooking()->setStatus(Status::CANCELLED);
        $this->em()->flush();
        $this->select('+12 days');
        self::assertSame(3, $this->bookingCount());
    }

    public function testInvalidDatesAreRefusedByTheServer(): void
    {
        $this->client->loginUser($this->consultant);

        $this->select('-1 day');
        self::assertResponseRedirects('/booking/request');
        $this->client->request('POST', '/booking/results', ['departureCity' => 'Paris', 'arrivalCity' => 'Rome', 'departureDate' => 'demain']);
        self::assertResponseRedirects('/booking/request');
        // AD105 lands at 20:00, SF105 leaves at 19:00 the same day.
        $this->select('+10 days', [
            'outboundFlightNumber' => 'AD105', 'inboundFlightNumber' => 'SF105',
            'returnDate' => date('Y-m-d', strtotime('+10 days')),
        ]);
        self::assertResponseRedirects('/booking/request');

        self::assertSame(0, $this->bookingCount());
    }

    public function testApprovalWithoutTokenIsRefused(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('POST', '/booking/' . $this->booking('+5 days')->getId() . '/approve');
        self::assertResponseStatusCodeSame(403);
    }

    public function testPastBookingIsListedUnderPastTrips(): void
    {
        $this->booking('-5 days');
        $this->client->loginUser($this->consultant);
        $this->client->request('GET', '/booking/list');
        self::assertSelectorExists('#tab-past [data-booking-item]');
        self::assertSelectorNotExists('#tab-upcoming [data-booking-item]');
    }

    public function testRegistrationCreatesAnInactiveAccountAttachedToAnAdmin(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Créer mon compte', [
            'register[firstName]' => 'Camille', 'register[lastName]' => 'Durand', 'register[birthDate]' => '1995-04-02',
            'register[email]' => 'camille@example.test',
            'register[plainPassword][first]' => self::PASSWORD, 'register[plainPassword][second]' => self::PASSWORD,
        ]);
        self::assertResponseRedirects('/login');

        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'camille@example.test']);
        self::assertFalse($user->isActive());
        self::assertSame('ACME', $user->getCompany()?->getNameCompany());
    }

    public function testEmptyRegistrationShowsErrorsInsteadOfCrashing(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Créer mon compte');
        self::assertResponseStatusCodeSame(422);
    }

    public function testForgotPasswordSendsAUsableLink(): void
    {
        $this->client->request('GET', '/forgot-password');
        $this->client->submitForm('Réinitialiser', ['email' => 'consultant@example.test']);
        self::assertEmailCount(1);
        preg_match('#/reset-password/[0-9a-f]+#', (string) self::getMailerMessage()->getHtmlBody(), $match);
        $this->client->request('GET', $match[0]);
        self::assertResponseIsSuccessful();
    }

    public function testContactFormSendsAnEmail(): void
    {
        $this->client->request('GET', '/');
        $this->client->submitForm('Envoyer', ['nom' => 'Durand', 'prenom' => 'Camille', 'email' => 'c@example.test', 'message' => 'Bonjour']);
        self::assertEmailCount(1);
    }

    /** @param string[] $roles */
    private function user(string $email, array $roles, Company $company): User
    {
        $user = (new User())->setEmail($email)->setFirstName('Test')->setLastName('Compte')
            ->setBirthDate(new \DateTime('1990-01-01'))->setRoles($roles)->setCompany($company)
            ->setPassword('unused')->setIsActive(true)->setMustChangePassword(false);
        $this->em()->persist($user);

        return $user;
    }

    private function booking(string $departure): Booking
    {
        $em = $this->em();
        $date = new \DateTimeImmutable($departure);
        $booking = (new Booking())->setUser($em->find(User::class, $this->consultant->getId()))
            ->setDepartureCity('Paris')->setArrivalCity('Rome')->setDepartureDate($date)->setArrivalDate($date)
            ->setOutboundAirline('Air Demo')->setOutboundFlightNumber('AD101')->setTravelClass('Économique')
            ->setAmount(120)->setStatus(Status::PENDING)->setCreatedAt($date)->setUpdatedAt($date);
        $em->persist($booking);
        $em->flush();

        return $booking;
    }

    /** @param array<string, string> $overrides */
    private function select(string $departure, array $overrides = []): void
    {
        $this->client->request('POST', '/booking/selection', $overrides + [
            'departureCity' => 'Paris', 'arrivalCity' => 'Rome', 'travelClass' => 'Économique',
            'departureDate' => date('Y-m-d', strtotime($departure)),
            'outboundAirline' => 'Air Demo', 'outboundFlightNumber' => 'AD101', 'departureTime' => '10:00', 'arrivalTime' => '11:00',
        ]);
    }

    private function bookingCount(): int
    {
        return $this->em()->getRepository(Booking::class)->count([]);
    }

    private function lastBooking(): Booking
    {
        $this->em()->clear();

        return $this->em()->getRepository(Booking::class)->findOneBy([], ['id' => 'DESC']);
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
