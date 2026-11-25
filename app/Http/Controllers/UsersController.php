<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\UpdateProfileRequest;
use App\Services\UserService;
use App\User;

class UsersController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index()
    {
        return view('users.index')->with('users', $this->userService->getAll());
    }

    public function edit()
    {
        return view('users.edit')->with('user', auth()->user());
    }

    public function update(UpdateProfileRequest $request)
    {
        $this->userService->updateProfile(auth()->user(), [
            'name' => $request->name,
            'about' => $request->about,
        ]);

        session()->flash('success', 'User profile updated successfully');

        return redirect()->back();
    }

    public function makeAdmin(User $user)
    {
        $this->authorize('makeAdmin', $user);

        $this->userService->makeAdmin($user);

        session()->flash('success', 'user made admin successfully');

        return redirect(route('users.index'));
    }

    public function makeCustomer(User $user)
    {
        $this->authorize('makeCustomer', $user);

        $this->userService->makeCustomer($user);

        session()->flash('success', 'user role changed to customer successfully');

        return redirect(route('users.index'));
    }
}
