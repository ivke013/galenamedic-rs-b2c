<?php

namespace Modules\Theme\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme as ThemeFacade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\Theme;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ThemeFileManagerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Theme $theme;
    protected string $themePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--force' => true]);

        if (class_exists(ThemeFacade::class)) {
            ThemeFacade::set('admin-default');
        }

        Store::firstOrCreate(
            ['code' => 'DEFAULT'],
            ['name' => 'Default', 'domain' => 'localhost', 'is_active' => true, 'is_default' => true]
        );

        Permission::create(['name' => 'themes.manage', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $role->givePermissionTo('themes.manage');

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);

        $this->themePath = base_path('themes') . '/storefront/filemanager-test';
        File::ensureDirectoryExists($this->themePath);
        File::put($this->themePath . '/theme.json', '{"name":"filemanager-test","title":"Test"}');
        File::put($this->themePath . '/test.txt', 'Hello World');
        File::ensureDirectoryExists($this->themePath . '/views');
        File::put($this->themePath . '/views/home.blade.php', '@extends("layouts.app")');

        $this->theme = Theme::create([
            'name' => 'filemanager-test',
            'title' => 'File Manager Test',
            'path' => 'storefront/filemanager-test',
            'type' => 'storefront',
        ]);
    }

    protected function tearDown(): void
    {
        if (File::isDirectory($this->themePath)) {
            File::deleteDirectory($this->themePath);
        }
        parent::tearDown();
    }

    public function test_files_index_requires_auth(): void
    {
        $response = $this->get(route('admin.themes.files', $this->theme->name));
        $response->assertRedirect();
    }

    public function test_files_index_requires_permission(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('admin.themes.files', $this->theme->name));
        $response->assertForbidden();
    }

    public function test_files_index_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.themes.files', $this->theme->name));
        $response->assertOk();
        $response->assertViewIs('theme::files.index');
        $response->assertSee('theme.json');
        $response->assertSee('test.txt');
    }

    public function test_files_index_returns_404_for_nonexistent_theme(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.themes.files', 'nonexistent-theme'));
        $response->assertNotFound();
    }

    public function test_list_files_returns_directory_contents(): void
    {
        $url = route('admin.themes.files.list', $this->theme->name);
        $response = $this->actingAs($this->admin)->getJson($url);

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('files', $data);
        $names = array_column($data['files'], 'name');
        $this->assertContains('theme.json', $names);
        $this->assertContains('views', $names);
    }

    public function test_list_files_in_subdirectory(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.themes.files.list', $this->theme->name) . '?path=views');

        $response->assertOk();
        $data = $response->json();
        $this->assertContains('home.blade.php', array_column($data['files'] ?? [], 'name'));
    }

    public function test_list_files_strips_path_traversal(): void
    {
        // Controller strips .. from path, so ../.. becomes empty - lists root
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.themes.files.list', $this->theme->name) . '?path=../..');

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('files', $data);
    }

    public function test_get_file_returns_content(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.themes.files.read', $this->theme->name) . '?path=test.txt');

        $response->assertOk();
        $data = $response->json();
        $this->assertSame('test.txt', $data['path']);
        $this->assertSame('Hello World', $data['content']);
        $this->assertSame('txt', $data['extension']);
    }

    public function test_get_file_returns_base64_for_image(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::put($this->themePath . '/img.png', $png);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.themes.files.read', $this->theme->name) . '?path=img.png');

        $response->assertOk();
        $data = $response->json();
        $this->assertTrue($data['isImage'] ?? false);
        $this->assertArrayHasKey('content', $data);
        $this->assertArrayHasKey('mime', $data);

        File::delete($this->themePath . '/img.png');
    }

    public function test_get_file_returns_404_for_nonexistent(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.themes.files.read', $this->theme->name) . '?path=nonexistent.txt');

        $response->assertNotFound();
    }

    public function test_save_file_updates_content(): void
    {
        $response = $this->actingAs($this->admin)
            ->putJson(route('admin.themes.files.write', $this->theme->name), [
                'path' => 'test.txt',
                'content' => 'Updated content',
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertSame('Updated content', File::get($this->themePath . '/test.txt'));
    }

    public function test_create_file_creates_new_file(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.themes.files.create', $this->theme->name), [
                'path' => 'newfile.php',
                'is_directory' => false,
                'content' => '<?php echo 1;',
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertFileExists($this->themePath . '/newfile.php');
        $this->assertSame('<?php echo 1;', File::get($this->themePath . '/newfile.php'));

        File::delete($this->themePath . '/newfile.php');
    }

    public function test_create_file_creates_directory(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.themes.files.create', $this->theme->name), [
                'path' => 'newdir',
                'is_directory' => true,
            ]);

        $response->assertOk();
        $this->assertDirectoryExists($this->themePath . '/newdir');

        File::deleteDirectory($this->themePath . '/newdir');
    }

    public function test_upload_file_saves_to_theme(): void
    {
        $file = UploadedFile::fake()->createWithContent('upload.txt', 'Uploaded content');

        $response = $this->actingAs($this->admin)
            ->post(route('admin.themes.files.upload', $this->theme->name), [
                'path' => '',
                'file' => $file,
            ]);

        $response->assertOk();
        $data = $response->json();
        $this->assertTrue($data['success'] ?? false);

        $this->assertFileExists($this->themePath . '/upload.txt');
        $this->assertSame('Uploaded content', File::get($this->themePath . '/upload.txt'));

        File::delete($this->themePath . '/upload.txt');
    }

    public function test_upload_file_returns_400_when_no_file(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.themes.files.upload', $this->theme->name), [
                'path' => '',
            ]);

        $response->assertStatus(400);
    }

    public function test_delete_file_removes_file(): void
    {
        File::put($this->themePath . '/todelete.txt', 'x');

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.themes.files.delete', $this->theme->name), [
                'path' => 'todelete.txt',
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);
        $this->assertFileDoesNotExist($this->themePath . '/todelete.txt');
    }

    public function test_delete_file_removes_directory(): void
    {
        File::ensureDirectoryExists($this->themePath . '/todelete');
        File::put($this->themePath . '/todelete/file.txt', 'x');

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.themes.files.delete', $this->theme->name), [
                'path' => 'todelete',
            ]);

        $response->assertOk();
        $this->assertDirectoryDoesNotExist($this->themePath . '/todelete');
    }

    public function test_delete_rejects_theme_root(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.themes.files.delete', $this->theme->name), [
                'path' => '',
            ]);

        $this->assertFalse($response->isSuccessful(), 'Deleting theme root should not succeed');
    }
}
