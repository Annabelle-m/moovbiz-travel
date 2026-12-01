<?php
namespace App\Booking\Enum;

enum Status: string
{
    case PENDING = 'pending';   // En attente
    case APPROVED = 'approved'; // Validée
    case REJECTED = 'rejected'; // Refusée
    case CANCELLED = 'cancelled'; // Annulée
    case UPCOMING = 'upcoming'; // À venir
    case PASSED = 'passed';     // Passé

    /**
     * Retourne la traduction en français de l'état.
     */
    public function getFrenchTranslation(): string
    {
        return match($this) {
            self::PENDING => 'En attente',
            self::APPROVED => 'Confirmé',
            self::REJECTED => 'Refusé',
            self::CANCELLED => 'Annulé',
            self::UPCOMING => 'À venir',
            self::PASSED => 'Passé',
        };
    }
}
?>