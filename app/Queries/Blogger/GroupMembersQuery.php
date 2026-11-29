<?php

declare(strict_types=1);

namespace App\Queries\Blogger;

use App\Builders\UserBuilder;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GroupMembersQuery
{
    private const int MAX_ITEMS_PER_PAGE = 500;

    /**
     * Handle the query to fetch group members for a blog owner.
     *
     * @param array{
     *     per_page: int|string,
     *     sort_by: 'email'|'name'|'joined_at'|'role',
     *     sort_dir: 'asc'|'desc',
     *     group_id?: mixed
     * } $filters
     */
    public function handle(array $filters, int $ownerId): LengthAwarePaginator
    {
        $groupId = $this->getGroupId($filters['group_id'] ?? null);

        return User::query()
            ->select(['users.id', 'users.name', 'users.email'])
            ->withGroupMembership()
            ->forGroupOwner($ownerId)
            ->when($groupId !== null, fn(UserBuilder $query) => $query->inGroup($groupId))
            ->orderByMemberField($filters['sort_by'], $filters['sort_dir'])
            ->paginate($this->getPerPage($filters['per_page']));
    }

    private function getGroupId(mixed $groupId): ?int
    {
        if (!is_string($groupId) && !is_int($groupId)) {
            return null;
        }

        $validatedGroupId = filter_var($groupId, FILTER_VALIDATE_INT);

        return is_int($validatedGroupId) && $validatedGroupId > 0 ? $validatedGroupId : null;
    }

    /**
     * Get the number of items per page.
     */
    private function getPerPage(int|string $perPage): int
    {
        if ($perPage === 'all') {
            return self::MAX_ITEMS_PER_PAGE;
        }

        return min((int) $perPage, self::MAX_ITEMS_PER_PAGE);
    }
}
