<?php

namespace App\Enums;

enum UserRole: String
{
    case ADMIN = "admin";
    case STAFF = "staff";
    case USER = "user";
}
