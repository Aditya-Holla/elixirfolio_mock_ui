<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use App\Models\UserAccessibility\GroupUser;
use App\Http\Requests\UserGroup\FetchUserGroupsRequest;
use App\Http\Requests\UserGroup\UpdateUserGroupsRequest;
use App\Http\Resources\UserAccessibility\GroupUserResource;

class UserGroupController extends Controller
{
    public function index(User $user, FetchUserGroupsRequest $request)
    {
        $groupEntities = QueryBuilder::for(GroupUser::class)
            ->where('user_id', $user->id)
            ->with('group.groupEntities')
            ->get();

        return GroupUserResource::collection($groupEntities);
    }

    public function store(User $user, UpdateUserGroupsRequest $request)
    {
        $user->groups()->sync($request->input('group_ids'));
    }
}
