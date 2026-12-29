<?php

namespace App\Enums;

enum ReliefCategory: string
{
    case Food = 'food';
    case Water = 'water';
    case Medicine = 'medicine';
    case Clothing = 'clothing';
}
