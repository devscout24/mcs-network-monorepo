<?php

namespace Tests\Feature;

use App\Mail\EngineerJobAssignedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EngineerJobAssignmentMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function createTestBooking(): Booking
    {
        return Booking::create([
            'reference' => 'MCS-TEST-' . uniqid(),
            'customer_name' => 'John Doe',
            'customer_email' => 'john.doe@example.com',
            'customer_phone' => '07123456789',
            'customer_address' => '10 Test Lane',
            'customer_city' => 'Manchester',
            'customer_postcode' => 'M1 1AA',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'preferred_time_slot' => 'Morning (8am - 12pm)',
            'status' => 'pending',
            'payment_status' => 'paid',
            'total_amount' => 150.00,
        ]);
    }

    public function test_assigning_engineer_via_api_sends_job_assigned_email(): void
    {
        Mail::fake();

        $admin = User::where('role', 'super_admin')->first();
        $engineer = Engineer::with('user')->first();
        $booking = $this->createTestBooking();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/bookings/{$booking->id}/assign", [
                'engineer_id' => $engineer->id,
            ]);

        $response->assertStatus(200);

        Mail::assertQueued(EngineerJobAssignedMail::class, function ($mail) use ($engineer, $booking) {
            return $mail->hasTo($engineer->user->email) &&
                   $mail->engineer->id === $engineer->id &&
                   $mail->job->booking_id === $booking->id;
        });
    }

    public function test_assigning_engineer_via_admin_web_sends_job_assigned_email(): void
    {
        Mail::fake();

        $admin = User::where('role', 'super_admin')->first();
        $engineer = Engineer::with('user')->first();
        $booking = $this->createTestBooking();

        $response = $this->actingAs($admin)
            ->post("/admin/bookings/{$booking->id}/assign", [
                'engineer_id' => $engineer->id,
            ]);

        $response->assertSessionHas('success');

        Mail::assertQueued(EngineerJobAssignedMail::class, function ($mail) use ($engineer, $booking) {
            return $mail->hasTo($engineer->user->email) &&
                   $mail->engineer->id === $engineer->id &&
                   $mail->job->booking_id === $booking->id;
        });
    }
}
