<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    /**
     * @return array<int, mixed>
     */
    public function listForUser(int $userId): array
    {
        return $this->categoryRepository->allForUser($userId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $userId, array $data): Category
    {
        return $this->categoryRepository->create([
            'user_id' => $userId,
            'name' => $data['name'],
            'color' => $data['color'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $userId, int $categoryId, array $data): Category
    {
        $category = $this->findOwnedCategory($userId, $categoryId);

        return $this->categoryRepository->update($category, $data);
    }

    public function delete(int $userId, int $categoryId): void
    {
        $category = $this->findOwnedCategory($userId, $categoryId);

        $this->categoryRepository->delete($category);
    }

    private function findOwnedCategory(int $userId, int $categoryId): Category
    {
        $category = $this->categoryRepository->findById($categoryId);

        if ($category === null) {
            throw new NotFoundHttpException('Categoria não encontrada.');
        }

        if ($category->user_id === null || $category->user_id !== $userId) {
            throw new AccessDeniedHttpException('Você não tem permissão para alterar esta categoria.');
        }

        return $category;
    }
}
