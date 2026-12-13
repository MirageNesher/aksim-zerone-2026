<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use App\Services\Support\ActivityLogger;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (Auth::user()?->isManager()) {
            $data['role'] = User::ROLE_CUSTOMER;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        ActivityLogger::log('user.created', $this->record, "Создан пользователь {$this->record->email} ({$this->record->role})");
    }
}
