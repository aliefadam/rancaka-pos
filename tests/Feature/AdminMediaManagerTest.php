<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\MediaEntry;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminMediaManagerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Superadmin, 'tenant_id' => null]);
    }

    public function test_only_superadmin_can_open_media_manager(): void
    {
        $this->actingAs($this->admin())->get(route('admin.media.index'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Media/Index')->where('limitBytes', 10 * 1024 * 1024 * 1024));

        $owner = User::factory()->create(['role' => UserRole::Owner, 'tenant_id' => Tenant::factory()]);
        $this->actingAs($owner)->get(route('admin.media.index'))->assertForbidden();
    }

    public function test_admin_can_create_folder_and_upload_private_image(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.media.folders.store'), [
            'parent_id' => 1,
            'name' => 'Promosi',
        ])->assertSessionHasNoErrors();

        $folder = MediaEntry::query()->where('name', 'Promosi')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.media.files.store'), [
            'parent_id' => $folder->id,
            'files' => [UploadedFile::fake()->image('promo.jpg')],
        ])->assertSessionHasNoErrors();

        $file = $folder->children()->where('type', 'file')->firstOrFail();
        Storage::disk('local')->assertExists($file->path);
        $this->assertSame('promo.jpg', $file->name);
    }

    public function test_upload_is_rejected_when_total_would_exceed_ten_gigabytes(): void
    {
        Storage::fake('local');
        MediaEntry::query()->create([
            'parent_id' => 1, 'type' => 'file', 'name' => 'existing.mp4',
            'path' => 'media-manager/existing.mp4', 'mime_type' => 'video/mp4',
            'size' => (10 * 1024 * 1024 * 1024) - 100,
        ]);

        $this->actingAs($this->admin())->post(route('admin.media.files.store'), [
            'parent_id' => 1,
            'files' => [UploadedFile::fake()->image('new.jpg')],
        ])->assertSessionHasErrors('files');

        $this->assertDatabaseMissing('media_entries', ['name' => 'new.jpg']);
        $this->assertEmpty(Storage::disk('local')->allFiles('media-manager'));
    }

    public function test_folder_names_and_upload_parent_are_validated(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.media.folders.store'), [
            'parent_id' => 1, 'name' => '../rahasia',
        ])->assertSessionHasErrors('name');

        $file = MediaEntry::query()->create([
            'parent_id' => 1, 'type' => 'file', 'name' => 'lama.jpg',
            'path' => 'media-manager/lama.jpg', 'mime_type' => 'image/jpeg', 'size' => 10,
        ]);
        $this->actingAs($admin)->post(route('admin.media.files.store'), [
            'parent_id' => $file->id,
            'files' => [UploadedFile::fake()->image('baru.jpg')],
        ])->assertSessionHasErrors('parent_id');
        $this->assertEmpty(Storage::disk('local')->allFiles('media-manager'));
    }

    public function test_preview_and_download_require_superadmin(): void
    {
        Storage::fake('local');
        $file = MediaEntry::query()->create([
            'parent_id' => 1, 'type' => 'file', 'name' => 'promo.jpg',
            'path' => 'media-manager/promo.jpg', 'mime_type' => 'image/jpeg', 'size' => 10,
        ]);
        Storage::disk('local')->put($file->path, 'contents');
        $this->get(route('admin.media.preview', $file))->assertRedirect();
        $this->actingAs($this->admin())->get(route('admin.media.preview', $file))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('admin.media.download', $file))->assertOk();
    }

    public function test_deleting_folder_removes_descendants_and_private_files(): void
    {
        Storage::fake('local');
        $folder = MediaEntry::query()->create(['parent_id' => 1, 'type' => 'folder', 'name' => 'Lama']);
        $file = $folder->children()->create([
            'type' => 'file', 'name' => 'lama.jpg', 'path' => 'media-manager/lama.jpg',
            'mime_type' => 'image/jpeg', 'size' => 10,
        ]);
        Storage::disk('local')->put($file->path, 'contents');

        $this->actingAs($this->admin())->delete(route('admin.media.destroy', $folder))->assertRedirect(route('admin.media.index'));

        $this->assertDatabaseMissing('media_entries', ['id' => $folder->id]);
        $this->assertDatabaseMissing('media_entries', ['id' => $file->id]);
        Storage::disk('local')->assertMissing($file->path);
    }
}
