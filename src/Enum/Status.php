<?php
namespace App\Enum;

enum Status: string
{
    case PENDING = 'pending';   // En attente
    case APPROVED = 'approved'; // Validée
    case REJECTED = 'rejected'; // Refusée
    case UPCOMING = 'upcoming'; // À venir
    case PASSED = 'passed';     // Passé

    /**
     * Retourne la traduction en français de l'état.
     */
    public function getFrenchTranslation(): string
    {
        return match($this) {
            self::PENDING => 'En attente',
            self::APPROVED => 'Validée',
            self::REJECTED => 'Refusée',
            self::UPCOMING => 'À venir',
            self::PASSED => 'Passé',
        };
    }
}
?>