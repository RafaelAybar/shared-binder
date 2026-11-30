<?php

namespace App\Enums;

/**
 * Cada valor se busca tal cual, con mayúscula, en mtg_cards.type_line, que está en inglés en
 * todos los idiomas. La etiqueta es el nombre del tipo en las cartas en español.
 */
enum MtgCardType: string
{
    case Artifact = 'Artifact';
    case Battle = 'Battle';
    case Creature = 'Creature';
    case Enchantment = 'Enchantment';
    case Instant = 'Instant';
    case Kindred = 'Kindred';
    case Land = 'Land';
    case Planeswalker = 'Planeswalker';
    case Sorcery = 'Sorcery';
    case Token = 'Token';

    public function label(): string
    {
        return match ($this) {
            self::Artifact => 'Artefacto',
            self::Battle => 'Batalla',
            self::Creature => 'Criatura',
            self::Enchantment => 'Encantamiento',
            self::Instant => 'Instantáneo',
            self::Kindred => 'Afín',
            self::Land => 'Tierra',
            self::Planeswalker => 'Planeswalker',
            self::Sorcery => 'Conjuro',
            self::Token => 'Ficha',
        };
    }
}
