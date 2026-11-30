<?php

namespace App\Enums;

enum GroupMemberSortField: string
{
    case Email = 'email';
    case Name = 'name';
    case JoinedAt = 'joined_at';
    case Role = 'role';
}
