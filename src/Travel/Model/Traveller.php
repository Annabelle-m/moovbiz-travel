<?php

namespace App\Travel\Model;

use App\Booking\Exception\InvalidBookingRequestException;

/** Identity asked by airlines to issue a ticket. */
final class Traveller
{
    public const TITLES = ['mr' => 'M.', 'mrs' => 'Mme'];
    private const NAME_MAX_LENGTH = 20;

    private function __construct(
        public readonly string $title,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $birthDate,
        public readonly string $email,
        public readonly string $phone,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws InvalidBookingRequestException
     */
    public static function fromInput(array $data): self
    {
        $text = static fn (string $key): string => trim(is_scalar($data[$key] ?? null) ? (string) $data[$key] : '');

        if (!isset(self::TITLES[$text('title')])) {
            throw new InvalidBookingRequestException('Choisissez une civilité.');
        }
        foreach (['firstName' => 'prénom', 'lastName' => 'nom'] as $key => $label) {
            if (!preg_match('/^[\p{Latin} \'-]{1,' . self::NAME_MAX_LENGTH . '}$/u', $text($key))) {
                throw new InvalidBookingRequestException(sprintf('Le %s doit contenir de 1 à %d lettres.', $label, self::NAME_MAX_LENGTH));
            }
        }
        $birthDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $text('birthDate'));
        if (!$birthDate || $birthDate->format('Y-m-d') !== $text('birthDate') || $birthDate > new \DateTimeImmutable('-18 years')) {
            throw new InvalidBookingRequestException('Le voyageur doit être majeur : vérifiez la date de naissance.');
        }
        if (!filter_var($text('email'), FILTER_VALIDATE_EMAIL)) {
            throw new InvalidBookingRequestException('Adresse e-mail invalide.');
        }

        return new self($text('title'), $text('firstName'), $text('lastName'), $text('birthDate'), $text('email'), self::phone($text('phone')));
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** French numbers become international ones: 06 12 34 56 78 is stored as +33612345678. */
    private static function phone(string $value): string
    {
        $phone = preg_replace('/[\s.()-]/', '', $value);
        $phone = preg_replace('/^00/', '+', $phone);
        $phone = preg_replace('/^0(?=[1-9]\d{8}$)/', '+33', $phone);
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            throw new InvalidBookingRequestException('Numéro de téléphone invalide. Exemple : 06 12 34 56 78 ou +44 20 7946 0000.');
        }

        return $phone;
    }
}
