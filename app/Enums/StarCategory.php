<?php

namespace App\Enums;

enum StarCategory: string
{
    case Film = 'film';
    case Music = 'music';
    case Sport = 'sport';
    case Stage = 'stage';
    case Television = 'television';
    case Other = 'other';
}
