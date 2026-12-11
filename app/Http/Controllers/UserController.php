<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UserIndexRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(UserIndexRequest $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->filters();

        return view('users.index', [
            'users' => $this->users->list($filters),
            'filters' => $filters,
        ]);
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        return view('users.show', [
            'user' => $user,
            'statusCounts' => $this->users->advertCountsByStatus($user),
            'adverts' => $this->users->adverts($user),
        ]);
    }
}
