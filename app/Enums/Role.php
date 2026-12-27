<?php
namespace App\Enums;

enum Role: string
{
    case Reporter = 'reporter';
    case Technician = 'technician';
    case Admin = 'admin';
}