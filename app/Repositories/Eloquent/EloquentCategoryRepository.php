<?php

namespace App\Repositories\Eloquent;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    /**
     * @return array<int, Category>
     */
    public function allForUser(int $userId): array
    {
        return Category::whereNull('user_id')
            ->orWhere('user_id', $userId)
            ->orderBy('name')
            ->get()
            ->all();
    }

    public function findById(int $id): ?Category
    {
        return Category::find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->refresh();
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }
}
