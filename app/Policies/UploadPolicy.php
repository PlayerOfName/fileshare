<?php

namespace App\Policies;

use App\Models\Upload;
use App\Models\User;

/**
 * Права пользователей сайта на файлы.
 * Администратор работает через отдельную панель /admin и сюда не попадает.
 */
class UploadPolicy
{
    /** Просмотр и скачивание: одобренный файл — всем (в т.ч. гостям), остальные — только владельцу */
    public function view(?User $user, Upload $upload): bool
    {
        return $upload->isApproved() || ($user && $user->id == $upload->user_id);
    }

    public function download(?User $user, Upload $upload): bool
    {
        return $this->view($user, $upload);
    }

    /** Загружать может любой незаблокированный пользователь */
    public function create(User $user): bool
    {
        return ! $user->is_blocked;
    }

    public function update(User $user, Upload $upload): bool
    {
        return ! $user->is_blocked && $user->id == $upload->user_id;
    }

    public function delete(User $user, Upload $upload): bool
    {
        return $user->id == $upload->user_id;
    }

    /** Комментировать и оценивать можно только одобренные файлы */
    public function comment(User $user, Upload $upload): bool
    {
        return ! $user->is_blocked && $upload->isApproved();
    }

    /** Свой файл оценить нельзя */
    public function rate(User $user, Upload $upload): bool
    {
        return $this->comment($user, $upload) && $user->id != $upload->user_id;
    }
}
