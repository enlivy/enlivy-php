<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetCategories: string
{
    use EnumValues;

    case LAND = 'land';
    case BUILDING = 'building';
    case BUILDING_IMPROVEMENT = 'building_improvement';
    case PLANT_AND_MACHINERY = 'plant_and_machinery';
    case VEHICLE = 'vehicle';
    case COMPUTER_EQUIPMENT = 'computer_equipment';
    case FURNITURE_AND_EQUIPMENT = 'furniture_and_equipment';
    case SOFTWARE = 'software';
    case INTANGIBLE_RIGHT = 'intangible_right';
    case OTHER = 'other';
    case SUPPLIES = 'supplies';
    case GOODS_FOR_RESALE = 'goods_for_resale';
}
