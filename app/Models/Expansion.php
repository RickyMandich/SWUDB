<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Expansion extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expansions';

    protected $primaryKey = 'expansion';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'expansion',
        'legal_date',
        'rotation',
        'confirmed',
        'group_main_expansion',
    ];

    protected $casts = [
        'legal_date' => 'date',
        'confirmed' => 'boolean',
    ];

    public function cards()
    {
        return $this->hasMany(Card::class, 'expansion', 'expansion');
    }

    public function mainExpansion()
    {
        return $this->belongsTo(Expansion::class, 'group_main_expansion', 'expansion');
    }

    public function subExpansions()
    {
        return $this->hasMany(Expansion::class, 'group_main_expansion', 'expansion');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('confirmed', true);
    }

    /**
     * Confirmed expansions legal in Premier: the last two started rotations plus any newer one. A rotation starts when
     * its first main set (`group_main_expansion` = itself) is out, so previews of a new one do not drop the oldest
     * Espansioni confermate legali in Premier: le ultime due rotazioni iniziate più le eventuali successive. Una
     * rotazione inizia quando esce il suo primo set principale (`group_main_expansion` = sé stesso): le anteprime
     * di una nuova non fanno uscire la più vecchia
     */
    public static function validExpansions(): Collection
    {
        $started = Expansion::query()
            ->whereColumn('group_main_expansion', 'expansion')
            ->whereDate('legal_date', '<=', today())
            ->distinct()
            ->orderByDesc('rotation')
            ->limit(2)
            ->pluck('rotation');

        return Expansion::confirmed()
            // con meno di due rotazioni iniziate non c'è ancora niente da far uscire
            ->when($started->count() === 2, fn ($query) => $query->where('rotation', '>=', $started->last()))
            ->pluck('expansion');
    }
}
