<?php

namespace App\Providers;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\DebtRepositoryInterface;
use App\Repositories\Contracts\ReceiptRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\EloquentCategoryRepository;
use App\Repositories\Eloquent\EloquentDebtRepository;
use App\Repositories\Eloquent\EloquentReceiptRepository;
use App\Repositories\Eloquent\EloquentTransactionRepository;
use App\Repositories\EloquentUserRepository;
use App\Services\Contracts\MailServiceInterface;
use App\Services\PhpMailerService;
use App\Services\ReceiptService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);
        $this->app->bind(TransactionRepositoryInterface::class, EloquentTransactionRepository::class);
        $this->app->bind(ReceiptRepositoryInterface::class, EloquentReceiptRepository::class);
        $this->app->bind(DebtRepositoryInterface::class, EloquentDebtRepository::class);
        $this->app->bind(MailServiceInterface::class, PhpMailerService::class);

        $this->app->when(ReceiptService::class)
            ->needs(Filesystem::class)
            ->give(fn (): Filesystem => Storage::disk('local'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
