<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function view(User $user, Page $page): bool
    {
        return $this->member($user, $page);
    }

    public function update(User $user, Page $page): bool
    {
        return $this->member($user, $page);
    }

    public function delete(User $user, Page $page): bool
    {
        return $this->member($user, $page);
    }

    public function restore(User $user, Page $page): bool
    {
        return $this->member($user, $page);
    }

    private function member(User $user, Page $page): bool
    {
        return $page->workspace->members()->whereKey($user->id)->exists();
    }
}
