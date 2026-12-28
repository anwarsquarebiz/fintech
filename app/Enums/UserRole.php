<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Sponsor = 'sponsor';
    case User = 'user';
}
