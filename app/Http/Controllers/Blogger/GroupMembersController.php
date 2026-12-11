<?php

namespace App\Http\Controllers\Blogger;

use App\Builders\SimpleSeoBuilder;
use App\Http\Controllers\Concerns\FormatsPaginator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Blogger\GroupMembersIndexRequest;
use App\Http\Requests\Blogger\StoreGroupMemberRequest;
use App\Http\Requests\Blogger\UpdateGroupMemberRequest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Queries\Blogger\GroupMembersQuery;
use App\Services\Blogger\GroupMemberService;
use App\Services\TranslationService;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GroupMembersController extends Controller
{
    use AuthorizesRequests, FormatsPaginator;

    public function __construct(
        private readonly GroupMemberService $memberService,
        private readonly TranslationService $translations,
        private readonly SimpleSeoBuilder $seoBuilder,
    ) {}

    /**
     * @throws FileNotFoundException
     */
    public function index(GroupMembersIndexRequest $request, GroupMembersQuery $query): Response
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $ownerId = $isAdmin && $request->filled('owner_id')
            ? $request->integer('owner_id', (int) $user->id, strict: true)
            : (int) $user->id;
        $groupId = $request->integer('group_id', strict: true) ?: null;

        /** @var array{
         *     per_page: int|string,
         *     sort_by: 'email'|'name'|'joined_at'|'role',
         *     sort_dir: 'asc'|'desc'
         * } $filters
         */
        $filters = $request->validated();

        $groups = Group::query()
            ->where('user_id', $ownerId)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        $queryParameters = array_replace($request->query(), $filters);
        unset($queryParameters['page']);

        $members = $query->handle($filters + [
            'group_id' => $groupId,
        ], $ownerId)->appends($queryParameters);

        // List of owners (users with at least one group) – for admin only
        $owners = [];
        if ($isAdmin) {
            $owners = User::query()
                ->select(['users.id', 'users.name', 'users.email'])
                ->whereIn('users.id', function ($q) {
                    $q->select('user_id')->from('groups')->distinct();
                })
                ->orderBy('name')
                ->get();
        }

        return Inertia::render('app/blogger/GroupMembers', [
            'filters' => [
                'group_id' => $groupId,
                'per_page' => $filters['per_page'],
                'sort_by' => $filters['sort_by'],
                'sort_dir' => $filters['sort_dir'],
                'owner_id' => $ownerId,
            ],
            'isAdmin' => $isAdmin,
            'groups' => $groups,
            'members' => $members->items(),
            'pagination' => $this->formatPagination($members),
            'owners' => $owners,
            'translations' => [
                'locale' => app()->getLocale(),
                'messages' => $this->translations->getPageTranslations('dashboard'),
            ],
            'seo' => $this->seoBuilder->build('Group Members')->toArray(),
        ]);
    }

    public function store(StoreGroupMemberRequest $request, Group $group): RedirectResponse
    {
        $this->memberService->addMember(
            $group,
            $request->validated('email'),
            $request->validated('role', GroupMember::ROLE_MEMBER),
        );

        return back()->with('success', __('Member added'));
    }

    public function update(UpdateGroupMemberRequest $request, Group $group, User $user): RedirectResponse
    {
        $this->memberService->updateMember($group, $user, $request->validated('role'));

        return back()->with('success', __('Role updated'));
    }

    public function destroy(Group $group, User $user): RedirectResponse
    {
        $this->authorize('manageMember', [$group, $user]);

        $this->memberService->removeMember($group, $user);

        return back()->with('success', __('Member removed'));
    }
}
