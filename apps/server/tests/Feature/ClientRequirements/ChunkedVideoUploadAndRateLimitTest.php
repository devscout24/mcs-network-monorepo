<?php

namespace Tests\Feature\ClientRequirements;

use App\Models\Engineer;
use App\Models\Job;
use App\Models\JobInspection;
use App\Models\JobPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChunkedVideoUploadAndRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Engineer $engineer;
    protected Job $job;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');

        $this->adminUser = User::where('role', 'super_admin')->firstOrFail();
        $this->job = Job::with('engineer.user')->whereNotNull('engineer_id')->firstOrFail();
        $this->engineer = $this->job->engineer;
    }

    public function test_chunked_video_upload_assembles_chunks_creates_video_record_and_cleans_temp_file(): void
    {
        Sanctum::actingAs($this->engineer->user);

        $uploadId = 'vid_test_assemble_001';
        $part1 = str_repeat('A', 1024);
        $part2 = str_repeat('B', 1024);
        $part3 = str_repeat('C', 512);

        // Chunk 0
        $res0 = $this->post("/api/engineer/jobs/{$this->job->id}/inspection/media/chunk", [
            'chunk' => UploadedFile::fake()->createWithContent('chunk0.mp4', $part1),
            'upload_id' => $uploadId,
            'chunk_index' => '0',
            'total_chunks' => '3',
            'filename' => 'walkthrough.mp4',
            'mime_type' => 'video/mp4',
            'caption' => 'Full roof inspection video',
        ]);
        $res0->assertStatus(200)->assertJson([
            'success' => true,
            'data' => ['completed' => false, 'chunk_index' => 0],
        ]);

        // Retry chunk 0 (ensures 'wb' overwrite works when chunk_index arrives as string '0')
        $res0Retry = $this->post("/api/engineer/jobs/{$this->job->id}/inspection/media/chunk", [
            'chunk' => UploadedFile::fake()->createWithContent('chunk0.mp4', $part1),
            'upload_id' => $uploadId,
            'chunk_index' => '0',
            'total_chunks' => '3',
            'filename' => 'walkthrough.mp4',
            'mime_type' => 'video/mp4',
            'caption' => 'Full roof inspection video',
        ]);
        $res0Retry->assertStatus(200);

        // Chunk 1
        $this->post("/api/engineer/jobs/{$this->job->id}/inspection/media/chunk", [
            'chunk' => UploadedFile::fake()->createWithContent('chunk1.mp4', $part2),
            'upload_id' => $uploadId,
            'chunk_index' => '1',
            'total_chunks' => '3',
            'filename' => 'walkthrough.mp4',
            'mime_type' => 'video/mp4',
            'caption' => 'Full roof inspection video',
        ])->assertStatus(200);

        // Final Chunk 2
        $resFinal = $this->post("/api/engineer/jobs/{$this->job->id}/inspection/media/chunk", [
            'chunk' => UploadedFile::fake()->createWithContent('chunk2.mp4', $part3),
            'upload_id' => $uploadId,
            'chunk_index' => '2',
            'total_chunks' => '3',
            'filename' => 'walkthrough.mp4',
            'mime_type' => 'video/mp4',
            'caption' => 'Full roof inspection video',
        ]);

        $resFinal->assertStatus(201)->assertJson([
            'success' => true,
            'data' => [
                'completed' => true,
                'media_type' => 'video',
                'caption' => 'Full roof inspection video',
            ],
        ]);

        $photoId = $resFinal->json('data.id');
        $photo = JobPhoto::findOrFail($photoId);

        // Exact assembled byte size (proves retry on chunk 0 did NOT double-append)
        $this->assertSame(strlen($part1 . $part2 . $part3), (int) $photo->file_size);
        $this->assertSame('video', $photo->media_type);
        $this->assertFileDoesNotExist(storage_path("app/chunks/{$uploadId}.part"));
    }

    public function test_chunked_upload_route_uses_dedicated_uploads_rate_limiter_above_60_per_minute(): void
    {
        Sanctum::actingAs($this->engineer->user);

        $uploadId = 'vid_rate_limit_check';
        $totalChunks = 65;

        for ($i = 0; $i < $totalChunks - 1; $i++) {
            $res = $this->post("/api/engineer/jobs/{$this->job->id}/inspection/media/chunk", [
                'chunk' => UploadedFile::fake()->createWithContent("c{$i}.mp4", 'chunkdata'),
                'upload_id' => $uploadId,
                'chunk_index' => (string) $i,
                'total_chunks' => (string) $totalChunks,
                'filename' => 'large_video.mp4',
                'mime_type' => 'video/mp4',
            ]);

            $this->assertNotSame(429, $res->getStatusCode(), "Chunk {$i} hit 429 Too Many Attempts!");
            $res->assertStatus(200);
        }

        // Cleanup final chunk
        $this->post("/api/engineer/jobs/{$this->job->id}/inspection/media/chunk", [
            'chunk' => UploadedFile::fake()->createWithContent('last.mp4', 'end'),
            'upload_id' => $uploadId,
            'chunk_index' => (string) ($totalChunks - 1),
            'total_chunks' => (string) $totalChunks,
            'filename' => 'large_video.mp4',
            'mime_type' => 'video/mp4',
        ])->assertStatus(201);
    }

    public function test_admin_job_detail_renders_video_player_open_link_and_hidden_email_modal(): void
    {
        Mail::fake();

        JobPhoto::create([
            'job_id' => $this->job->id,
            'photo_url' => '/storage/job-media/sample-roof.mp4',
            'media_type' => 'video',
            'caption' => 'Roof damp video',
            'file_size' => 1048576,
            'mime_type' => 'video/mp4',
        ]);

        JobPhoto::create([
            'job_id' => $this->job->id,
            'photo_url' => '/storage/job-media/sample-photo.jpg',
            'media_type' => 'photo',
            'caption' => 'Habitation check photo',
            'file_size' => 204800,
            'mime_type' => 'image/jpeg',
        ]);

        if (!$this->job->inspection) {
            JobInspection::create([
                'job_id' => $this->job->id,
                'inspection_form_id' => \App\Models\InspectionForm::firstOrFail()->id,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);
        }

        $response = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.jobs.show', $this->job->id));

        $response->assertStatus(200);

        // Video player + external open link for video items
        $response->assertSee('<video src="/storage/job-media/sample-roof.mp4" controls', false);
        $response->assertSee('href="/storage/job-media/sample-roof.mp4" target="_blank"', false);

        // Clickable photo link for photo items
        $response->assertSee('href="/storage/job-media/sample-photo.jpg" target="_blank"', false);

        // Share report modal starts hidden and has no conflicting flex class on outer container
        $response->assertSee(
            '<div id="shareReportModal" class="fixed inset-0 z-50 bg-obsidian-950/80 backdrop-blur-sm hidden">',
            false
        );

        // Submitting email report redirects back with success message and modal remains hidden
        $emailRes = $this->actingAs($this->adminUser, 'web')
            ->from(route('admin.jobs.show', $this->job->id))
            ->post(route('admin.jobs.inspection.email', $this->job->id), [
                'email' => 'customer@example.com',
                'custom_notes' => 'Report attached.',
            ]);

        $emailRes->assertRedirect(route('admin.jobs.show', $this->job->id));
        $emailRes->assertSessionHas('success');

        $afterPage = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.jobs.show', $this->job->id));
        $afterPage->assertSee('Emailed to customer@example.com');
        $afterPage->assertSee(
            '<div id="shareReportModal" class="fixed inset-0 z-50 bg-obsidian-950/80 backdrop-blur-sm hidden">',
            false
        );
    }
}
