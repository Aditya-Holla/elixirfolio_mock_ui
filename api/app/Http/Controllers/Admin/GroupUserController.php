<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use App\Models\UserAccessibility\Group;
use App\Models\UserAccessibility\GroupUser;
use App\Http\Requests\GroupUser\FetchGroupUsersRequest;
use App\Http\Requests\GroupUser\UpdateGroupUsersRequest;
use App\Http\Resources\UserAccessibility\GroupUserResource;

class GroupUserController extends Controller
{
    public function index(Group $group, FetchGroupUsersRequest $request)
    {
        $groupEntities = QueryBuilder::for(GroupUser::class)
            ->where('group_id', $group->id)
            ->with('group.groupEntities')
            ->get();

        return GroupUserResource::collection($groupEntities);
    }

    public function store(Group $group, UpdateGroupUsersRequest $request)
    {
        $group->users()->sync($request->input('user_ids'));
    }
}
