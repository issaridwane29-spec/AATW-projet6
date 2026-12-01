<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QrCode extends Model
{
    protected $table = 'qr_codes';

    public $timestamps = false;

    protected $fillable = [
        'titre',
        'contenu',
        'type',
        'code_court',
        'nb_scans_max',
        'nb_scans_actuel',
        'statut',
        'date_creation',
        'date_expiration',
        'id_user',
        'id_perso',
    ];

    protected function casts(): array
    {
        return [
            'nb_scans_max' => 'integer',
            'nb_scans_actuel' => 'integer',
            'date_creation' => 'datetime',
            'date_expiration' => 'datetime',
        ];
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class, 'qr_id');
    }

    public function hasReachedQuota(): bool
    {
        return $this->nb_scans_max > 0 && $this->nb_scans_actuel >= $this->nb_scans_max;
    }

    public function isExpiredByDate(): bool
    {
        return $this->date_expiration !== null && $this->date_expiration->isPast();
    }

    public function canBeScanned(): bool
    {
        return $this->statut === 'ACTIF'
            && ! $this->isExpiredByDate()
            && ! $this->hasReachedQuota();
    }
}