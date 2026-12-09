<?php

namespace App\Enums;

enum LabStatus: string
{
    case Tersedia = 'tersedia';
    case Maintenance = 'maintenance';
    case Terjadwal = 'terjadwal';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Maintenance => 'Maintenance',
            self::Terjadwal => 'Terjadwal',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Tersedia => 'btn-success',   
            self::Maintenance => 'btn-warning',
            self::Terjadwal => 'btn-info-subtle',
        };
    }

    public function toggle(): self
    {
        return match ($this) {
            self::Tersedia => self::Maintenance,   
            self::Maintenance => self::Tersedia,
            self::Terjadwal => self::Terjadwal,
        };
    }
}
