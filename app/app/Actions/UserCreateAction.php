<?php

namespace App\Actions;

use App\Models\User;

class UserCreateAction
{
    public function __construct(
        public WorkspaceCreateAction $createWorkspace,
    ) {}

    public function __invoke(string $name, string $email, string $password): User
    {
        $user = User::query()
            ->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

        $workspace = ($this->createWorkspace)(
            name: $user->name."'s Workspace",
            user: $user,
        );

        $user->update(['default_workspace_id' => $workspace->id]);

        return $user;
    }
}
