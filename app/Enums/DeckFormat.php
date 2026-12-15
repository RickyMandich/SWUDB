<?php

namespace App\Enums;

enum DeckFormat: string
{
    case Premier = 'premier';
    case Eternal = 'eternal';
    case TwinSuns = 'twin_suns';

    /**
     * Name shown to people ("Twin Suns", not "twin_suns")
     * Nome mostrato a video ("Twin Suns", non "twin_suns")
     */
    public function label(): string
    {
        return match ($this) {
            self::Premier => 'Premier',
            self::Eternal => 'Eternal',
            self::TwinSuns => 'Twin Suns',
        };
    }
}
