<?php

declare(strict_types=1);

namespace Enlivy;

/**
 * @property string $id
 * @property string|null $slug
 * @property string $type Either 'standard' or 'pipeline'
 * @property EnlivyObject|array{} $title_lang_map
 * @property EnlivyObject|array{} $description_lang_map
 * @property bool $has_input_target
 * @property string|null $input_target_entity
 * @property mixed $input_data
 * @property array|null $entity_schemas Admin only
 * @property string|null $deleted_by_user_id Admin only
 * @property string|null $deleted_at Admin only
 * @property string|null $created_at Admin only
 * @property string|null $updated_at Admin only
 * @property (EnlivyObject&object{data: mixed})|null $deleted_by_user
 */
class AiAgent extends ApiResource
{
    public const ?string OBJECT_NAME = 'ai_agent';
}
