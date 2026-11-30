<?php

namespace App\DataTransferObjects\Blogger;

use App\Enums\GroupMemberSortDirection;
use App\Enums\GroupMemberSortField;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class GroupMemberFiltersData
{
    public function __construct(
        public ?int $group_id,
        public int|string $per_page,
        public GroupMemberSortField $sort_by,
        public GroupMemberSortDirection $sort_dir,
        public ?int $owner_id = null,
    ) {}
}
