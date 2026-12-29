<?php

namespace App\Enums;

enum VolunteerSkill: string
{
    case FirstAid = 'first_aid';
    case Driving = 'driving';
    case Cooking = 'cooking';
    case Rescue = 'rescue';
    case Teaching = 'teaching';
    case Medical = 'medical';
    case Logistics = 'logistics';
    case Communication = 'communication';
}
