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

    public function test_the_scheduler_and_a_job_say_that_they_ran(): void
    {
        $this->getJson('/exercise/runs')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/exercise/runs')->assertOk()->assertExactJson([]);

        $this->artisan('schedule:run')->assertSuccessful();
        $this->getJson('/exercise/runs')->assertOk()->assertJsonStructure(['scheduler' => ['token', 'user', 'ago']]);

        config(['queue.default' => 'database']);
        $this->postJson('/exercise/jobs', ['queue' => 'emails', 'token' => 'abc'])->assertAccepted();
        $this->getJson('/exercise/runs')->assertJsonMissingPath('queue:emails');
        $this->artisan('queue:work', ['--queue' => 'default', '--stop-when-empty' => true]);
        $this->getJson('/exercise/runs')->assertJsonMissingPath('queue:emails');
        $this->artisan('queue:work', ['--queue' => 'default,emails', '--stop-when-empty' => true]);
        $this->getJson('/exercise/runs')->assertJsonPath('queue:emails.token', 'abc');

        $this->postJson('/exercise/jobs', ['queue' => 'not a name', 'token' => 'x'])->assertUnprocessable();
    }

    public function test_the_exercise_endpoints_log_in_upload_and_delete(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        User::create(['name' => 'x', 'email' => 'test@example.com', 'password' => 'a-long-password']);

        $this->postJson('/exercise/documents', ['title' => 'x'])->assertUnauthorized();
        $this->postJson('/exercise/login', ['email' => 'test@example.com', 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/exercise/login', ['email' => 'test@example.com', 'password' => 'a-long-password'])->assertOk();

        $made = $this->post('/exercise/documents', [
            'title' => 'Test',
            'public_file' => UploadedFile::fake()->create('a.bin', 100),
            'private_file' => UploadedFile::fake()->create('b.bin', 100),
        ], ['Accept' => 'application/json'])->assertCreated()->json();

        Storage::disk('public')->assertExists($made['public_file']);
        Storage::disk('local')->assertExists($made['private_file']);
        $this->get($made['private_url'])->assertOk();

        config(['testapp.max_upload_kb' => 50]);
        $this->post('/exercise/documents', ['title' => 'Big', 'public_file' => UploadedFile::fake()->create('c.bin', 100)], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('public_file');

        $this->deleteJson("/exercise/documents/{$made['id']}")->assertOk();
        Storage::disk('public')->assertMissing($made['public_file']);
        Storage::disk('local')->assertMissing($made['private_file']);
    }
}
