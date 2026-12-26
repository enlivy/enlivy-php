<?php

declare(strict_types=1);

namespace Enlivy\Enums\Asset;

use Enlivy\Enums\Concern\EnumValues;

enum AssetInUseReasons: string
{
    use EnumValues;

    case PLACE_HOLDS_QUANTITY = 'place_holds_quantity';
    case PLACE_HAS_CHILD_PLACES = 'place_has_child_places';
    case TYPE_HAS_ASSETS = 'type_has_assets';
    case ASSET_HAS_MOVEMENTS = 'asset_has_movements';
    case MOVEMENT_ACKNOWLEDGED = 'movement_acknowledged';
    case MOVEMENT_IS_A_RECEIPT = 'movement_is_an_acquisition';
    case ISSUE_HAS_RETURNS = 'issue_has_returns';
    case ASSET_IN_BOOKS_REGISTER = 'asset_in_books_register';
    case ASSET_TYPE_IN_TRASH = 'asset_type_in_trash';
    case ASSET_PLACE_IN_TRASH = 'asset_place_in_trash';
    case PLACE_PARENT_IN_TRASH = 'place_parent_in_trash';
    case ASSET_ON_A_COUNT = 'asset_on_a_count';
    case COUNT_APPROVED = 'count_approved';
    case COUNT_NAMED_BY_RECEIPT = 'count_named_by_acquisition';
    case COUNT_LIST_RECORDED = 'count_list_recorded';
    case MOVEMENT_OF_AN_APPROVED_COUNT = 'movement_of_an_approved_count';
    case HOLDER_HOLDS_ASSETS = 'holder_holds_assets';
}
