<?php

namespace App\Domains\Content\Infrastructure\Services;

use App\Domains\Content\Infrastructure\Models\Project;
use App\Domains\Media\Infrastructure\FileUploadHelper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    public const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    public const IMAGE_DIRECTORY = 'du_an/images';

    public function getAll(?int $danhMucId = null, int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Project::query()->with('category')->latest()->orderByDesc('du_an_id');

        if ($danhMucId) {
            $query->where('danh_muc_du_an_id', $danhMucId);
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where('ten_du_an', 'like', $like)
                    ->orWhere('dia_diem', 'like', $like)
                    ->orWhere('san_pham', 'like', $like);
            });
        }

        $perPage = in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::PER_PAGE_OPTIONS[0];

        return $query->paginate($perPage);
    }

    public function findById(int $id): Project
    {
        return Project::findOrFail($id);
    }

    public function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (Project::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('du_an_id', '!=', $ignoreId))->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $newFiles
     * @param  list<string>|null  $order  tokens "e:<path>" (kept image) or "n:<index>" (new file); first is the cover
     */
    public function create(array $data, array $newFiles, ?array $order = null): Project
    {
        $model = new Project($this->attributes($data));

        return $this->saveWithImages($model, $newFiles, $order);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $newFiles
     * @param  list<string>|null  $order  null keeps the current images and appends the new ones
     */
    public function update(int $id, array $data, array $newFiles = [], ?array $order = null): Project
    {
        $model = $this->findById($id);
        $model->fill($this->attributes($data));

        return $this->saveWithImages($model, $newFiles, $order);
    }

    public function destroy(int $id): void
    {
        $this->destroyMany([$id]);
    }

    /**
     * Delete projects with their images and their links to products.
     *
     * @param  list<int>  $ids
     */
    public function destroyMany(array $ids): int
    {
        $projects = Project::query()->whereIn('du_an_id', $ids)->get();
        if ($projects->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($projects) {
            $keys = $projects->modelKeys();
            if (Schema::hasTable('product_projects')) {
                DB::table('product_projects')->whereIn('du_an_id', $keys)->delete();
            }
            Project::query()->whereIn('du_an_id', $keys)->delete();
        });

        foreach ($projects as $project) {
            foreach ((array) $project->images as $img) {
                FileUploadHelper::delete($img);
            }
        }

        return $projects->count();
    }

    public function removeImageFromJson(int $id, string $imagePathToRemove): Project
    {
        $model = $this->findById($id);
        $currentImages = is_array($model->images) ? $model->images : [];

        $newImages = array_filter($currentImages, fn ($path) => $path !== $imagePathToRemove);
        $model->update(['images' => empty($newImages) ? null : array_values($newImages)]);
        FileUploadHelper::delete($imagePathToRemove);

        return $model->fresh();
    }

    /** @param array<string, mixed> $data */
    private function attributes(array $data): array
    {
        return [
            'ten_du_an' => $data['ten_du_an'],
            'dia_diem' => $data['dia_diem'],
            'san_pham' => $data['san_pham'],
            'nam' => $data['nam'] ?? null,
            'dien_tich' => isset($data['dien_tich']) && $data['dien_tich'] !== '' ? $data['dien_tich'] : null,
            'danh_muc_du_an_id' => $data['danh_muc_du_an_id'],
        ];
    }

    /**
     * Build the final image list in the requested order, save the project,
     * then delete the files that left the list.
     *
     * @param  list<UploadedFile>  $newFiles
     * @param  list<string>|null  $order
     */
    private function saveWithImages(Project $model, array $newFiles, ?array $order): Project
    {
        $current = array_values(array_filter((array) $model->images, 'is_string'));
        $plan = $this->imagePlan($current, count($newFiles), $order);

        if ($plan === []) {
            throw ValidationException::withMessages(['images' => 'Dự án cần ít nhất một ảnh.']);
        }

        $uploaded = [];
        try {
            $final = [];
            foreach ($plan as $entry) {
                if ($entry['kind'] === 'existing') {
                    $final[] = $entry['path'];

                    continue;
                }
                $path = FileUploadHelper::upload($newFiles[$entry['index']], self::IMAGE_DIRECTORY);
                $uploaded[] = $path;
                $final[] = $path;
            }

            $model->images = $final;
            $this->saveWithUniqueSlug($model);
        } catch (\Throwable $e) {
            array_walk($uploaded, fn (string $path) => FileUploadHelper::delete($path));
            throw $e;
        }

        foreach (array_diff($current, $final) as $removed) {
            FileUploadHelper::delete($removed);
        }

        return $model->fresh();
    }

    /**
     * The slug is chosen right before the insert, and chosen again if another
     * request took it meanwhile (e.g. the same form submitted twice).
     */
    private function saveWithUniqueSlug(Project $model): void
    {
        $needsSlug = ! $model->exists || $model->isDirty('ten_du_an');

        for ($attempt = 1; ; $attempt++) {
            if ($needsSlug) {
                $model->slug = $this->generateUniqueSlug($model->ten_du_an, $model->exists ? $model->du_an_id : null);
            }
            try {
                DB::transaction(fn () => $model->save());

                return;
            } catch (UniqueConstraintViolationException $e) {
                if (! $needsSlug || $attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @param  list<string>  $current
     * @param  list<string>|null  $order
     * @return list<array{kind: 'existing', path: string}|array{kind: 'new', index: int}>
     */
    private function imagePlan(array $current, int $newCount, ?array $order): array
    {
        if ($order === null) {
            return [
                ...array_map(fn (string $path) => ['kind' => 'existing', 'path' => $path], $current),
                ...array_map(fn (int $index) => ['kind' => 'new', 'index' => $index], $newCount > 0 ? range(0, $newCount - 1) : []),
            ];
        }

        $plan = [];
        $seenPaths = [];
        $seenNew = [];
        foreach ($order as $token) {
            $token = (string) $token;
            if (str_starts_with($token, 'e:')) {
                $path = substr($token, 2);
                // Only images the project already has can be kept.
                if (in_array($path, $current, true) && ! isset($seenPaths[$path])) {
                    $seenPaths[$path] = true;
                    $plan[] = ['kind' => 'existing', 'path' => $path];
                }
            } elseif (preg_match('/^n:(\d+)$/', $token, $match)) {
                $index = (int) $match[1];
                if ($index < $newCount && ! isset($seenNew[$index])) {
                    $seenNew[$index] = true;
                    $plan[] = ['kind' => 'new', 'index' => $index];
                }
            }
        }

        // A new file the order forgot is still kept, at the end.
        for ($index = 0; $index < $newCount; $index++) {
            if (! isset($seenNew[$index])) {
                $plan[] = ['kind' => 'new', 'index' => $index];
            }
        }

        return $plan;
    }
}
