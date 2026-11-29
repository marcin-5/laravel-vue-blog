<?php

declare(strict_types=1);

namespace App\Queries\Blogger;

use App\Builders\UserBuilder;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class GroupMembersQuery
{
    private const int MAX_ITEMS_PER_PAGE = 100000;

    /**
     * Handle the query to fetch group members for a blog owner.
     */
    public function handle(Request $request, int $ownerId): LengthAwarePaginator
    {
        $groupId = $this->getGroupId($request->input('group_id'));
        $sortBy = $this->getSortBy($request->input('sort_by'));
        $sortDirection = $this->getSortDirection($request->input('sort_dir', 'asc'));

        return User::query()
            ->select(['users.id', 'users.name', 'users.email'])
            ->withGroupMembership()
            ->forGroupOwner($ownerId)
            ->when($groupId !== null, fn(UserBuilder $query) => $query->inGroup($groupId))
            ->orderByMemberField($sortBy, $sortDirection)
            ->paginate($this->getPerPage($request))
            ->withQueryString();
    }

    private function getGroupId(mixed $groupId): ?int
    {
        if (!is_string($groupId) && !is_int($groupId)) {
            return null;
        }

        $validatedGroupId = filter_var($groupId, FILTER_VALIDATE_INT);

        return is_int($validatedGroupId) && $validatedGroupId > 0 ? $validatedGroupId : null;
    }

    private function getSortBy(mixed $sortBy): string
    {
        return in_array($sortBy, ['email', 'name', 'joined_at', 'role'], true)
            ? $sortBy
            : 'email';
    }

    private function getSortDirection(mixed $direction): string
    {
        return in_array($direction, ['asc', 'desc'], true)
            ? $direction
            : 'asc';
    }

    /**
     * Get the number of items per page.
     */
    private function getPerPage(Request $request): int
    {
        $perPage = $request->input('per_page', 10);

        if ($perPage === 'all') {
            return self::MAX_ITEMS_PER_PAGE;
        }

        if ((!is_string($perPage) && !is_int($perPage)) || !ctype_digit((string) $perPage)) {
            return 10;
        }

        return max(1, (int) $perPage);
    }
}
