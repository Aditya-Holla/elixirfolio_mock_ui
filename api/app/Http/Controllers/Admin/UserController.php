<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use App\Http\Requests\User\FetchUserRequest;
use App\Http\Requests\User\FetchUsersRequest;
use App\Http\Resources\UserAccessibility\UserResource;

class UserController extends Controller
{
    public function index(FetchUsersRequest $request)
    {
        $users = QueryBuilder::for(User::class)
            ->allowedFilters([
                AllowedFilter::partial('term', 'name'),
            ])
            ->paginate(request()->input('per_page', 20));

        return UserResource::collection($users);
    }

    public function show(User $user, FetchUserRequest $request)
    {
        $user->load('groups.groupEntities');

        return UserResource::make($user);
    }
}
