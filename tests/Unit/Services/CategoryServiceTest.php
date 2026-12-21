<?php

namespace Tests\Unit\Services;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Services\CategoryService;
use Mockery;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    private CategoryRepositoryInterface&MockInterface $categoryRepository;

    private CategoryService $categoryService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoryRepository = Mockery::mock(CategoryRepositoryInterface::class);
        $this->categoryService = new CategoryService(
            categoryRepository: $this->categoryRepository,
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_list_returns_default_and_user_categories(): void
    {
        $userId = 1;
        $expected = [
            ['id' => 1, 'user_id' => null, 'name' => 'Alimentação', 'color' => '#3f5231'],
            ['id' => 2, 'user_id' => $userId, 'name' => 'Assinaturas', 'color' => '#9e734c'],
        ];

        $this->categoryRepository
            ->shouldReceive('allForUser')
            ->once()
            ->with($userId)
            ->andReturn($expected);

        $result = $this->categoryService->listForUser($userId);

        $this->assertSame($expected, $result);
    }

    public function test_update_denies_modifying_system_default_category(): void
    {
        $defaultCategory = new Category([
            'user_id' => null,
            'name' => 'Moradia',
            'color' => '#4a6b51',
        ]);
        $defaultCategory->id = 10;

        $this->categoryRepository
            ->shouldReceive('findById')
            ->once()
            ->with(10)
            ->andReturn($defaultCategory);

        $this->categoryRepository->shouldNotReceive('update');

        $this->expectException(AccessDeniedHttpException::class);

        $this->categoryService->update(userId: 1, categoryId: 10, data: ['name' => 'Alterado']);
    }

    public function test_delete_denies_removing_system_default_category(): void
    {
        $defaultCategory = new Category([
            'user_id' => null,
            'name' => 'Transporte',
            'color' => '#4a6b51',
        ]);
        $defaultCategory->id = 11;

        $this->categoryRepository
            ->shouldReceive('findById')
            ->once()
            ->with(11)
            ->andReturn($defaultCategory);

        $this->categoryRepository->shouldNotReceive('delete');

        $this->expectException(AccessDeniedHttpException::class);

        $this->categoryService->delete(userId: 1, categoryId: 11);
    }

    public function test_update_denies_modifying_another_users_category(): void
    {
        $otherUsersCategory = new Category([
            'user_id' => 99,
            'name' => 'Categoria Privada',
            'color' => '#9e734c',
        ]);
        $otherUsersCategory->id = 20;

        $this->categoryRepository
            ->shouldReceive('findById')
            ->once()
            ->with(20)
            ->andReturn($otherUsersCategory);

        $this->categoryRepository->shouldNotReceive('update');

        $this->expectException(AccessDeniedHttpException::class);

        $this->categoryService->update(userId: 1, categoryId: 20, data: ['name' => 'Hack']);
    }

    public function test_delete_denies_removing_another_users_category(): void
    {
        $otherUsersCategory = new Category([
            'user_id' => 99,
            'name' => 'Categoria Privada',
            'color' => '#9e734c',
        ]);
        $otherUsersCategory->id = 21;

        $this->categoryRepository
            ->shouldReceive('findById')
            ->once()
            ->with(21)
            ->andReturn($otherUsersCategory);

        $this->categoryRepository->shouldNotReceive('delete');

        $this->expectException(AccessDeniedHttpException::class);

        $this->categoryService->delete(userId: 1, categoryId: 21);
    }

    public function test_owner_can_update_own_category(): void
    {
        $ownCategory = new Category([
            'user_id' => 1,
            'name' => 'Lazer',
            'color' => '#4a6b51',
        ]);
        $ownCategory->id = 30;

        $updatedCategory = new Category([
            'user_id' => 1,
            'name' => 'Entretenimento',
            'color' => '#3f5231',
        ]);
        $updatedCategory->id = 30;

        $this->categoryRepository
            ->shouldReceive('findById')
            ->once()
            ->with(30)
            ->andReturn($ownCategory);

        $this->categoryRepository
            ->shouldReceive('update')
            ->once()
            ->with($ownCategory, ['name' => 'Entretenimento', 'color' => '#3f5231'])
            ->andReturn($updatedCategory);

        $result = $this->categoryService->update(
            userId: 1,
            categoryId: 30,
            data: ['name' => 'Entretenimento', 'color' => '#3f5231'],
        );

        $this->assertSame('Entretenimento', $result->name);
    }
}
