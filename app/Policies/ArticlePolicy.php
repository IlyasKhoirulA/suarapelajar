<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\OrganizationalUnit;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasEditorialScope($user)
            && $this->hasPermission($user, 'content.view');
    }

    public function view(User $user, Article $article): bool
    {
        return $this->hasPermissionForArticle($user, 'content.view', $article);
    }

    public function create(User $user): bool
    {
        return $this->hasEditorialScope($user)
            && $this->hasPermission($user, 'content.create');
    }

    public function update(User $user, Article $article): bool
    {
        return $this->hasPermissionForArticle($user, 'content.update', $article);
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->hasRole('super-admin')
            && $user->canViewAllOrganizationalUnits()
            && $this->hasPermissionForArticle($user, 'content.delete', $article);
    }

    public function publish(User $user, Article $article): bool
    {
        return $this->hasPermissionForArticle($user, 'content.publish', $article);
    }

    public function archive(User $user, Article $article): bool
    {
        return $this->hasPermissionForArticle($user, 'content.archive', $article);
    }

    private function hasPermissionForArticle(User $user, string $permission, Article $article): bool
    {
        return $this->hasPermission($user, $permission)
            && $this->canAccessArticle($user, $article);
    }

    private function hasPermission(User $user, string $permission): bool
    {
        return $user->is_active
            && $this->hasEditorialScope($user)
            && $user->hasPermissionTo($permission);
    }

    private function hasEditorialScope(User $user): bool
    {
        return $user->canViewAllOrganizationalUnits()
            || $user->canViewOwnPcUnit();
    }

    private function canAccessArticle(User $user, Article $article): bool
    {
        $unit = $article->relationLoaded('organizationalUnit')
            ? $article->organizationalUnit
            : OrganizationalUnit::query()->find($article->organizational_unit_id);

        return $unit !== null && $user->canAccessOrganizationalUnit($unit);
    }
}
