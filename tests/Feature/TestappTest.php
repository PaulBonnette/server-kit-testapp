<?php

namespace Tests\Feature;

use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TestappTest extends TestCase
{
    use RefreshDatabase;

    public function test_selfcheck_passes(): void
    {
        $this->getJson('/selfcheck')->assertOk()->assertJson(['ok' => true]);
    }

    public function test_the_panel_needs_a_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_the_user_command_makes_a_login_that_works(): void
    {
        $this->artisan('testapp:user', ['email' => 'test@example.com'])->assertFailed(); // no password given

        $user = User::create(['name' => 'x', 'email' => 'test@example.com', 'password' => 'a-long-password']);
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_uploads_go_to_their_disks_and_the_private_one_needs_a_login(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateDocument::class)
            ->fillForm([
                'title' => 'Test',
                'public_file' => UploadedFile::fake()->create('public.pdf', 100),
                'private_file' => UploadedFile::fake()->create('private.pdf', 100),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = Document::sole();
        Storage::disk('public')->assertExists($document->public_file);
        Storage::disk('local')->assertExists($document->private_file);

        $this->get("/documents/{$document->id}/private")->assertOk();
        auth()->logout();
        $this->get("/documents/{$document->id}/private")->assertRedirect('/admin/login');

        $document->delete();
        Storage::disk('public')->assertMissing($document->public_file);
        Storage::disk('local')->assertMissing($document->private_file);
    }

    public function test_an_upload_over_the_limit_is_refused(): void
    {
        Storage::fake('public');
        config(['testapp.max_upload_kb' => 100]);
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateDocument::class)
            ->fillForm([
                'title' => 'Too big',
                'public_file' => UploadedFile::fake()->create('big.pdf', 200),
            ])
            ->call('create')
            ->assertHasFormErrors(['public_file']);
    }
}
