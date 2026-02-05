<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AvatarService
{
    public function update(User $user, UploadedFile $file): string
    {
        $dir = $this->getBasePath();
        if (! File::isDirectory($dir)) {
            File::ensureDirectoryExists($dir);
        }

        $this->removeFile($user->avatar);

        $name = Str::random(40) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);
        $relativePath = $this->getRelativePath() . '/' . $name;

        return $relativePath;
    }

    public function remove(User $user): void
    {
        $this->removeFile($user->avatar);
    }

    /**
     * Remove avatar file by relative path (e.g. avatars/xxx.jpg).
     */
    protected function removeFile(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }
        if (str_starts_with($relativePath, $this->getRelativePath() . '/') && File::exists(public_path($relativePath))) {
            File::delete(public_path($relativePath));
        } elseif (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    protected function getRelativePath(): string
    {
        return config('userprofile.avatar_path', 'avatars');
    }

    protected function getBasePath(): string
    {
        return public_path($this->getRelativePath());
    }
}
