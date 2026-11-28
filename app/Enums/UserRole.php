<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Operator = 'operator';
    case FieldOfficer = 'field_officer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Supervisor => 'Supervisor / Reviewer',
            self::Operator => 'Operator Data',
            self::FieldOfficer => 'Petugas Lapangan',
        };
    }
}
