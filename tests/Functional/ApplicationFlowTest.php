<?php

namespace App\Tests\Functional;

use App\Account\Entity\Company;
use App\Account\Entity\User;
use App\Account\Service\AccountDeletionService;
use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Tests\Support\FakeApis;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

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

    protected function tearDown(): void
    {
        $_ENV['DUFFEL_TOKEN'] = $_SERVER['DUFFEL_TOKEN'] = '';
        $_ENV['STRIPE_SECRET_KEY'] = $_SERVER['STRIPE_SECRET_KEY'] = '';
        parent::tearDown();
    }

    public function testEveryPageRenders(): void
    {
        foreach (['/', '/login', '/register', '/forgot-password'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }

        $pages = ['/profile/', '/profile/edit', '/booking/home', '/booking/request', '/booking/request?type=train', '/booking/request?type=hotel', '/booking/request?type=car', '/booking/list'];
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

    public function testBookingFromSearchToTicketAndRefund(): void
    {
        $this->client->loginUser($this->consultant);
        $this->client->request('GET', '/booking/request');
        $crawler = $this->client->submitForm('Rechercher', [
            'departureCity' => 'Paris', 'arrivalCity' => 'Rome, Italie (FCO)',
            'departureDate' => date('Y-m-d', strtotime('+10 days')), 'returnDate' => date('Y-m-d', strtotime('+12 days')),
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.mb-flash--info', 'Vols simulés');
        $first = $crawler->filter('input[name="offer"]')->first();
        $this->client->request('POST', '/booking/selection', ['offer' => $first->attr('value'), 'amount' => '1']);
        self::assertEmailCount(2); // traveller + referent

        $booking = $this->lastBooking();
        self::assertSame($first->attr('data-price'), number_format((float) $booking->getAmount(), 2, ',', ' ') . ' €');
        self::assertSame(Status::PENDING, $booking->getStatus());
        $this->client->followRedirect();
        self::assertSelectorNotExists('a[href$="/payment"]');
        $url = '/booking/' . $booking->getId();
        $this->client->request('GET', "$url/payment");
        self::assertResponseRedirects("$url/confirmation"); // not approved yet

        $this->client->loginUser($this->admin);
        $this->client->request('GET', "$url/confirmation");
        $this->client->submitForm('Accepter la réservation');
        self::assertEmailCount(1);
        self::assertStringContainsString("$url/payment", (string) self::getMailerMessage()->getHtmlBody());

        // Wrong details, then a refused card, then an accepted one.
        $this->client->loginUser($this->consultant);
        $this->pay($url, ['phone' => '123']);
        self::assertResponseStatusCodeSame(422);
        $this->pay($url);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        $this->client->submitForm('Payer', ['card' => 'refused']);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('GET', "$url/payment/return"); // the address alone proves nothing
        self::assertFalse($this->lastBooking()->isPaid());

        $this->client->request('GET', "$url/payment/demo");
        $this->client->submitForm('Payer', ['card' => 'accepted']);
        $this->client->followRedirect();
        self::assertEmailCount(1);
        $booking = $this->lastBooking();
        self::assertTrue($booking->isPaid());
        self::assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $booking->getTicketReference());
        self::assertNull($booking->getTraveller());
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', $booking->getTicketReference());

        // Coming back to the return address neither pays nor issues again.
        $this->client->request('GET', "$url/payment/return");
        self::assertEmailCount(0);
        self::assertSame($booking->getTicketReference(), $this->lastBooking()->getTicketReference());

        $this->client->loginUser($this->admin);
        $this->client->request('GET', "$url/delete"); // link used by the admin list
        $this->client->submitForm('Annuler la réservation');
        $booking = $this->lastBooking();
        self::assertSame(Status::CANCELLED, $booking->getStatus());
        self::assertNotNull($booking->getRefundedAt());
    }

    #[DataProvider('otherTypes')]
    public function testTrainHotelAndCarFromSearchToRefund(string $type, string $origin, string $city, string $class, string $document): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('GET', "/booking/request?type=$type");
        $fields = ['arrivalCity' => $city, 'travelClass' => $class,
            'departureDate' => date('Y-m-d', strtotime('+10 days')), 'returnDate' => date('Y-m-d', strtotime('+12 days'))];
        $crawler = $this->client->submitForm('Rechercher', $fields + ($origin ? ['departureCity' => $origin] : []));
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Confirmer ma sélection', ['offer' => $crawler->filter('input[name="offer"]')->attr('value')]);
        self::assertEmailCount(1);
        $booking = $this->lastBooking();
        self::assertSame($type, $booking->getType()->value);
        self::assertSame(date('Y-m-d', strtotime('+12 days')), $booking->getReturnDate()->format('Y-m-d'));
        $url = '/booking/' . $booking->getId();
        foreach (["$url/confirmation", '/booking/list', '/admin/dashboard', '/admin/bookings/company', '/consultant/dashboard'] as $page) {
            $this->client->request('GET', $page);
            self::assertResponseIsSuccessful($page);
            self::assertSelectorTextContains('main', explode(',', $booking->getArrivalCity())[0]);
        }

        $this->pay($url);
        $this->client->followRedirect();
        $this->client->submitForm('Payer', ['card' => 'accepted']);
        $this->client->followRedirect();
        self::assertEmailCount(1);
        self::assertStringContainsString("Votre $document", (string) self::getMailerMessage()->getSubject());
        self::assertNotNull($this->lastBooking()->getTicketReference());

        $this->client->request('GET', "$url/delete");
        $this->client->submitForm('Annuler la réservation');
        self::assertNotNull($this->lastBooking()->getRefundedAt());
    }

    /** @return iterable<string, array{string, string, string, string, string}> */
    public static function otherTypes(): iterable
    {
        yield 'train' => ['train', 'Paris', 'Lyon Part-Dieu, France', 'Première', 'billet'];
        yield 'hotel' => ['hotel', '', 'Rome', 'Suite', 'bon de réservation'];
        yield 'car' => ['car', '', 'Nice, France', 'SUV', 'bon de réservation'];
    }

    public function testDuffelAndStripeFromSearchToRefund(): void
    {
        $this->useApis('245.50');
        $this->client->loginUser($this->admin);
        $crawler = $this->search('+10 days');
        self::assertSelectorTextContains('.mb-flash--info', 'Duffel');
        $this->client->request('POST', '/booking/selection', ['offer' => $crawler->filter('input[name="offer"]')->attr('value')]);
        $booking = $this->lastBooking();
        self::assertSame('duffel', $booking->getFlightProvider());
        self::assertSame('ZZ100', $booking->getOutboundFlightNumber());
        $url = '/booking/' . $booking->getId();

        // The price went up: the new one is shown before any payment.
        FakeApis::$price = '260.00';
        $this->pay($url);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.mb-flash--error', '260,00');
        self::assertSame('260.00', $this->lastBooking()->getAmount());

        $this->pay($url);
        self::assertResponseRedirects(FakeApis::CHECKOUT_URL);
        $this->client->request('GET', "$url/payment/return");
        self::assertFalse($this->lastBooking()->isPaid());

        FakeApis::$paid = true;
        $this->client->request('GET', "$url/payment/return");
        self::assertSame('PNR123', $this->lastBooking()->getTicketReference());

        $this->client->request('GET', "$url/delete");
        $this->client->submitForm('Annuler la réservation');
        self::assertSame(Status::CANCELLED, $this->lastBooking()->getStatus());
        self::assertSame(1, FakeApis::$refunds);
        self::assertSame(1, FakeApis::$cancellations);
    }

    public function testPaymentIsRefundedWhenTheAirlineRefusesTheOrder(): void
    {
        $this->useApis('245.50');
        $this->client->loginUser($this->admin);
        $crawler = $this->search('+10 days');
        $this->client->request('POST', '/booking/selection', ['offer' => $crawler->filter('input[name="offer"]')->attr('value')]);
        $url = '/booking/' . $this->lastBooking()->getId();
        $this->pay($url);
        FakeApis::$paid = true;
        FakeApis::$orderFails = true;
        $this->client->request('GET', "$url/payment/return");

        $booking = $this->lastBooking();
        self::assertSame(1, FakeApis::$refunds);
        self::assertNull($booking->getTicketReference());
        self::assertTrue($booking->isPayable());
        self::assertNull($booking->getTraveller());
    }

    public function testSimulatedFlightsReplaceDuffelWhenItIsDown(): void
    {
        $this->useApis('245.50');
        FakeApis::$down = true;
        $this->client->loginUser($this->consultant);
        $this->search('+10 days');
        self::assertSelectorTextContains('.mb-flash--info', 'Vols simulés');
    }

    public function testOnlyTheTravellerOrTheirAdminCanPay(): void
    {
        $em = $this->em();
        $company = (new Company())->setNameCompany('Autre')->setAddress('2 rue B')->setZipCode('69000')
            ->setCity('Lyon')->setEmail('autre@example.test')->setPhone('0400000000');
        $em->persist($company);
        $stranger = $this->user('autre-admin@example.test', ['ROLE_ADMIN'], $company);
        $booking = $this->booking('+5 days')->setStatus(Status::APPROVED);
        $em->flush();

        $this->client->loginUser($stranger);
        foreach (['payment', 'payment/return', 'payment/demo', 'confirmation', 'send-emails'] as $page) {
            $this->client->request('GET', '/booking/' . $booking->getId() . '/' . $page);
            self::assertResponseStatusCodeSame(403, $page);
        }
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/booking/' . $booking->getId() . '/payment');
        self::assertResponseIsSuccessful();
        $this->client->request('POST', '/booking/' . $booking->getId() . '/payment');
        self::assertResponseStatusCodeSame(403); // no CSRF token
    }

    public function testDeletingAnAccountRefundsPaidTrips(): void
    {
        $booking = $this->booking('+5 days')->setStatus(Status::APPROVED)->setPayment('demo', 'demo_paid_1')
            ->setPaidAt(new \DateTimeImmutable())->setTicket('ABC234', 'sim_1');
        $this->em()->flush();

        static::getContainer()->get(AccountDeletionService::class)->delete($booking->getUser());

        $booking = $this->lastBooking();
        self::assertSame(Status::CANCELLED, $booking->getStatus());
        self::assertNotNull($booking->getRefundedAt());
    }

    public function testBookingOverTheRemainingBudgetIsRefused(): void
    {
        $this->client->loginUser($this->consultant);
        $this->select('+10 days');
        // The budget covers the first trip and nothing more.
        $booking = $this->lastBooking();
        $booking->getUser()->setBudget((int) $booking->getAmount() + 5);
        $this->em()->flush();

        $this->select('+11 days');
        self::assertResponseRedirects('/booking/request?type=flight');
        self::assertSame(1, $this->bookingCount());

        // A cancelled trip gives its amount back.
        $this->lastBooking()->setStatus(Status::CANCELLED);
        $this->em()->flush();
        $this->select('+10 days');
        self::assertSame(2, $this->bookingCount());
    }

    public function testInvalidSearchesAndUnknownOffersAreRefused(): void
    {
        $this->client->loginUser($this->consultant);

        foreach ([['departureDate' => date('Y-m-d', strtotime('-1 day'))], ['departureDate' => 'demain'],
            ['arrivalCity' => 'Atlantide'], ['arrivalCity' => 'Paris'], ['travelClass' => 'Soute']] as $overrides) {
            $this->search('+10 days', $overrides);
            self::assertResponseRedirects('/booking/request?type=flight');
        }
        $this->client->request('POST', '/booking/selection', ['offer' => 'sim_invente']);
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

    /** Duffel and Stripe answer through FakeApis for the rest of the test. */
    private function useApis(string $price): void
    {
        FakeApis::reset($price);
        $_ENV['DUFFEL_TOKEN'] = $_SERVER['DUFFEL_TOKEN'] = 'duffel_test_x';
        $_ENV['STRIPE_SECRET_KEY'] = $_SERVER['STRIPE_SECRET_KEY'] = 'sk_test_x';
    }

    /** @param array<string, string> $overrides */
    private function search(string $departure, array $overrides = []): Crawler
    {
        return $this->client->request('POST', '/booking/results', $overrides + [
            'departureCity' => 'Paris', 'arrivalCity' => 'Rome', 'travelClass' => 'Économique',
            'departureDate' => date('Y-m-d', strtotime($departure)),
        ]);
    }

    /** Searches a one-way trip and books the cheapest offer. */
    private function select(string $departure): void
    {
        $offer = $this->search($departure)->filter('input[name="offer"]')->attr('value');
        $this->client->request('POST', '/booking/selection', ['offer' => $offer]);
    }

    /** @param array<string, string> $overrides */
    private function pay(string $bookingUrl, array $overrides = []): void
    {
        $this->client->request('GET', "$bookingUrl/payment");
        $this->client->submitForm('Passer au paiement', $overrides + ['title' => 'mrs', 'phone' => '06 12 34 56 78']);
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
