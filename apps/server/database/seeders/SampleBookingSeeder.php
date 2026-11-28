<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\PayoutRequest;
use App\Models\Review;
use App\Models\Service;
use App\Models\Vehicle;
use App\Services\InspectionFormResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SampleBookingSeeder extends Seeder
{
    public function run(): void
    {
        $daveEngineer = Engineer::whereHas('user', function ($q) {
            $q->where('email', 'dave@mcsnetwork.co.uk');
        })->first();

        $habitationCheck = Service::where('slug', 'motorhome-habitation-check')->first();
        $caravanService = Service::where('slug', 'caravan-servicing')->first();
        $gasSafety = Service::where('slug', 'gas-safety-checks')->first();
        $electricalCheck = Service::where('slug', 'electrical-checks')->first() ?? $habitationCheck;
        $dampCheck = Service::where('slug', 'water-damp-checks')->first() ?? $habitationCheck;
        $repairs = Service::where('slug', 'repairs')->first() ?? $habitationCheck;

        if (!$daveEngineer || !$habitationCheck) {
            return;
        }

        $seededReferences = [
            'MCS-2026-DM101', 'MCS-2026-DM201', 'MCS-2026-DM501',
            'MCS-2026-TM101', 'MCS-2026-TM102', 'MCS-2026-TM201', 'MCS-2026-TM301',
            'MCS-2026-TM701', 'MCS-2026-TM502', 'MCS-2026-TM503', 'MCS-2026-TM504',
            'MCS-2026-TM099', 'MCS-2026-SJ301', 'MCS-2026-MR204',
        ];

        $existingBookings = Booking::whereIn('reference', $seededReferences)->get();
        foreach ($existingBookings as $b) {
            $jobs = Job::where('booking_id', $b->id)->get();
            foreach ($jobs as $j) {
                Review::where('job_id', $j->id)->delete();
                Earning::where('job_id', $j->id)->delete();
                $j->photos()->delete();
                $j->checklistResponses()->delete();
                if ($j->inspection) {
                    $j->inspection->responses()->delete();
                    $j->inspection->delete();
                }
                $j->delete();
            }
            $b->items()->delete();
            $b->vehicle()->delete();
            $b->payments()->delete();
            $b->delete();
        }

        PayoutRequest::where('reference_number', 'WD-2026-TM001')->delete();

        // 1. A new upcoming job for Dave
        $bookingNew = Booking::create([
            'reference' => 'MCS-2026-DM101',
            'customer_name' => 'James Harrison',
            'customer_email' => 'james.harrison@example.com',
            'customer_phone' => '07712 345678',
            'customer_address' => '42 Meadow Lane, Headingley',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS6 1AA',
            'latitude' => 53.8200,
            'longitude' => -1.5800,
            'preferred_date' => now()->addDays(2),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'notes' => 'Motorhome is parked in private driveway on the left.',
            'total_amount' => 195.00,
            'deposit_amount' => 50.00,
            'payment_status' => 'authorized',
            'status' => 'assigned',
            'stripe_payment_intent_id' => 'pi_test_' . Str::random(24),
        ]);

        BookingItem::create([
            'booking_id' => $bookingNew->id,
            'service_id' => $habitationCheck->id,
            'price_at_booking' => 195.00,
        ]);

        Vehicle::create([
            'booking_id' => $bookingNew->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Auto-Trail',
            'model' => 'Tracker EKS',
            'year' => '2021',
            'registration_number' => 'YK21 ABC',
            'current_location_type' => 'home',
            'site_location_notes' => 'Driveway clear for engineer van access.',
        ]);

        Job::create([
            'booking_id' => $bookingNew->id,
            'engineer_id' => $daveEngineer->id,
            'status' => 'new',
            'engineer_notes' => null,
        ]);

        // 2. An accepted job in progress
        $bookingAccepted = Booking::create([
            'reference' => 'MCS-2026-DM201',
            'customer_name' => 'Eleanor Vance',
            'customer_email' => 'eleanor.vance@example.com',
            'customer_phone' => '07722 889900',
            'customer_address' => '15 Ash Grove, Chapel Allerton',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS7 3PD',
            'latitude' => 53.8300,
            'longitude' => -1.5300,
            'preferred_date' => now()->addDays(1),
            'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
            'notes' => 'Caravan is on storage site. Gate code is 4921.',
            'total_amount' => 315.00,
            'deposit_amount' => 75.00,
            'payment_status' => 'authorized',
            'status' => 'confirmed',
            'stripe_payment_intent_id' => 'pi_test_' . Str::random(24),
        ]);

        BookingItem::create([
            'booking_id' => $bookingAccepted->id,
            'service_id' => $caravanService->id,
            'price_at_booking' => 195.00,
        ]);

        if ($gasSafety) {
            BookingItem::create([
                'booking_id' => $bookingAccepted->id,
                'service_id' => $gasSafety->id,
                'price_at_booking' => 120.00,
            ]);
        }

        Vehicle::create([
            'booking_id' => $bookingAccepted->id,
            'vehicle_type' => 'caravan',
            'make' => 'Swift',
            'model' => 'Challenger 580',
            'year' => '2019',
            'registration_number' => 'CR-580-SW',
            'current_location_type' => 'storage_facility',
            'site_location_notes' => 'Plot 38B near main water point.',
        ]);

        Job::create([
            'booking_id' => $bookingAccepted->id,
            'engineer_id' => $daveEngineer->id,
            'status' => 'accepted',
            'accepted_at' => now()->subHours(4),
        ]);

        // 3. A completed job with earnings and review
        $bookingCompleted = Booking::create([
            'reference' => 'MCS-2026-DM501',
            'customer_name' => 'Robert Taylor',
            'customer_email' => 'robert.taylor@example.com',
            'customer_phone' => '07733 445566',
            'customer_address' => '8 Victoria Promenade',
            'customer_city' => 'Harrogate',
            'customer_postcode' => 'HG1 5EE',
            'latitude' => 53.9900,
            'longitude' => -1.5400,
            'preferred_date' => now()->subDays(3),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'notes' => 'Completed annual check.',
            'total_amount' => 195.00,
            'deposit_amount' => 195.00,
            'payment_status' => 'captured',
            'status' => 'completed',
            'stripe_payment_intent_id' => 'pi_test_' . Str::random(24),
        ]);

        BookingItem::create([
            'booking_id' => $bookingCompleted->id,
            'service_id' => $habitationCheck->id,
            'price_at_booking' => 195.00,
        ]);

        Vehicle::create([
            'booking_id' => $bookingCompleted->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Bailey',
            'model' => 'Autograph 79-4',
            'year' => '2022',
            'registration_number' => 'BL22 XYZ',
            'current_location_type' => 'home',
            'site_location_notes' => 'Driveway parking.',
        ]);

        $completedJob = Job::create([
            'booking_id' => $bookingCompleted->id,
            'engineer_id' => $daveEngineer->id,
            'status' => 'completed',
            'accepted_at' => now()->subDays(4),
            'started_at' => now()->subDays(3)->setTime(8, 30),
            'completed_at' => now()->subDays(3)->setTime(11, 45),
            'engineer_notes' => 'All systems in excellent order. Gas tightness 0.0 mbar drop over 2 mins. Moisture readings under 12% throughout.',
        ]);

        // Inspection & Checklists for completed job
        $inspection = \App\Services\InspectionFormResolver::resolveForJob($completedJob);
        if ($inspection) {
            $inspection->load('responses.inspectionItem');
            $inspection->update([
                'status' => 'submitted',
                'vin' => $bookingCompleted->vehicle?->vin ?? 'VF123456789012345',
                'registration' => $bookingCompleted->vehicle?->registration_number ?? 'MH23 ABC',
                'mileage' => '12500',
            ]);
            foreach ($inspection->responses as $resp) {
                $resp->update([
                    'status' => $resp->inspectionItem?->response_type === 'yes_no' ? 'no' : 'pass',
                    'notes' => 'Tested OK',
                ]);
            }
        }

        // Earning record for Dave
        Earning::create([
            'engineer_id' => $daveEngineer->id,
            'job_id' => $completedJob->id,
            'gross_amount' => 195.00,
            'platform_fee' => 29.25, // 15% platform commission
            'net_amount' => 165.75,
            'status' => 'available',
        ]);

        // Customer Review 1 (Dave Miller - Published)
        Review::create([
            'job_id' => $completedJob->id,
            'engineer_id' => $daveEngineer->id,
            'token' => Str::random(60),
            'overall_rating' => 5,
            'punctuality_rating' => 5,
            'quality_rating' => 5,
            'communication_rating' => 5,
            'comment' => 'Dave arrived on time, was extremely thorough with the damp report and explained every finding clearly. Superb service!',
            'is_published' => true,
            'published_at' => now()->subDays(2),
        ]);

        $tomEngineer = Engineer::whereHas('user', fn($q) => $q->where('email', 'tom@mcsnetwork.co.uk'))->first();
        $sarahEngineer = Engineer::whereHas('user', fn($q) => $q->where('email', 'sarah@mcsnetwork.co.uk'))->first();
        $markEngineer = Engineer::whereHas('user', fn($q) => $q->where('email', 'mark@mcsnetwork.co.uk'))->first();

        // 4. Comprehensive Connected Jobs & Payouts for Tom Mitchell (Main Test Engineer)
        if ($tomEngineer) {
            // A. New Job 1 (Under "New (2)" tab)
            $bTomNew1 = Booking::create([
                'reference' => 'MCS-2026-TM101',
                'customer_name' => 'James Harrison',
                'customer_email' => 'james.harrison@example.com',
                'customer_phone' => '07712 345678',
                'customer_address' => '42 Meadow Lane, Headingley',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS6 1AA',
                'latitude' => 53.8200,
                'longitude' => -1.5800,
                'preferred_date' => now()->addDays(1),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'notes' => 'Motorhome is parked in private driveway on the left.',
                'total_amount' => 195.00,
                'deposit_amount' => 50.00,
                'payment_status' => 'authorized',
                'status' => 'assigned',
            ]);
            BookingItem::create([
                'booking_id' => $bTomNew1->id,
                'service_id' => $habitationCheck->id,
                'price_at_booking' => 195.00,
            ]);
            Vehicle::create([
                'booking_id' => $bTomNew1->id,
                'vehicle_type' => 'motorhome',
                'make' => 'Auto-Trail',
                'model' => 'Tracker EKS',
                'year' => '2021',
                'registration_number' => 'YK21 ABC',
                'current_location_type' => 'home',
                'site_location_notes' => 'Driveway clear for engineer van access.',
            ]);
            Job::create([
                'booking_id' => $bTomNew1->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'new',
            ]);

            // B. New Job 2 (Under "New (2)" tab)
            $bTomNew2 = Booking::create([
                'reference' => 'MCS-2026-TM102',
                'customer_name' => 'Rebecca Miller',
                'customer_email' => 'rebecca.miller@example.com',
                'customer_phone' => '07744 556677',
                'customer_address' => '14 Otley Road, Headingley',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS6 2HG',
                'latitude' => 53.8250,
                'longitude' => -1.5750,
                'preferred_date' => now()->addDays(2),
                'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
                'notes' => 'Caravan kept behind garage.',
                'total_amount' => 120.00,
                'deposit_amount' => 50.00,
                'payment_status' => 'authorized',
                'status' => 'assigned',
            ]);
            BookingItem::create([
                'booking_id' => $bTomNew2->id,
                'service_id' => $gasSafety->id,
                'price_at_booking' => 120.00,
            ]);
            Vehicle::create([
                'booking_id' => $bTomNew2->id,
                'vehicle_type' => 'caravan',
                'make' => 'Bailey',
                'model' => 'Pegasus Grande',
                'year' => '2020',
                'registration_number' => 'BA20 PEG',
                'current_location_type' => 'home',
            ]);
            Job::create([
                'booking_id' => $bTomNew2->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'new',
            ]);

            // C. Accepted Scheduled Job (Under "Accepted (1)" tab)
            $bTomAccepted = Booking::create([
                'reference' => 'MCS-2026-TM201',
                'customer_name' => 'Eleanor Vance',
                'customer_email' => 'eleanor.vance@example.com',
                'customer_phone' => '07722 889900',
                'customer_address' => '15 Ash Grove, Chapel Allerton',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS7 3PD',
                'latitude' => 53.8300,
                'longitude' => -1.5300,
                'preferred_date' => now()->addHours(2),
                'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
                'notes' => 'Caravan is on storage site. Gate code is 4921.',
                'total_amount' => 315.00,
                'deposit_amount' => 75.00,
                'payment_status' => 'authorized',
                'status' => 'confirmed',
            ]);
            BookingItem::create([
                'booking_id' => $bTomAccepted->id,
                'service_id' => $caravanService->id,
                'price_at_booking' => 195.00,
            ]);
            BookingItem::create([
                'booking_id' => $bTomAccepted->id,
                'service_id' => $gasSafety->id,
                'price_at_booking' => 120.00,
            ]);
            Vehicle::create([
                'booking_id' => $bTomAccepted->id,
                'vehicle_type' => 'caravan',
                'make' => 'Swift',
                'model' => 'Challenger 580',
                'year' => '2019',
                'registration_number' => 'CR580SW',
                'current_location_type' => 'storage_facility',
                'site_location_notes' => 'Plot 38B near main water point.',
            ]);
            Job::create([
                'booking_id' => $bTomAccepted->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'accepted',
                'accepted_at' => now()->subHours(3),
            ]);

            // D. In-Progress On-Site Job (Under "In Progress (1)" tab)
            $bTomProgress = Booking::create([
                'reference' => 'MCS-2026-TM301',
                'customer_name' => 'Marcus Brody',
                'customer_email' => 'marcus.brody@example.com',
                'customer_phone' => '07766 112233',
                'customer_address' => '9 Roundhay Park Road',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS8 1AA',
                'latitude' => 53.8240,
                'longitude' => -1.5050,
                'preferred_date' => now(),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'notes' => 'Parked on driveway. Customer is at home.',
                'total_amount' => 220.00,
                'deposit_amount' => 50.00,
                'payment_status' => 'authorized',
                'status' => 'confirmed',
            ]);
            BookingItem::create([
                'booking_id' => $bTomProgress->id,
                'service_id' => $habitationCheck->id,
                'price_at_booking' => 220.00,
            ]);
            Vehicle::create([
                'booking_id' => $bTomProgress->id,
                'vehicle_type' => 'motorhome',
                'make' => 'Elddis',
                'model' => 'Autoquest 185',
                'year' => '2022',
                'registration_number' => 'EL22 MTR',
                'current_location_type' => 'home',
            ]);
            $jobTomProgress = Job::create([
                'booking_id' => $bTomProgress->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'in_progress',
                'accepted_at' => now()->subHours(2),
                'started_at' => now()->subHour(),
                'engineer_notes' => 'Arrived on site. Commenced external bodywork and gas tightness testing.',
            ]);
            InspectionFormResolver::resolveForJob($jobTomProgress);

            // E. Completed Job 1 (Under "Completed (4)" tab)
            $bookingTom1 = Booking::create([
                'reference' => 'MCS-2026-TM701',
                'customer_name' => 'David Clarke',
                'customer_email' => 'david.clarke@example.com',
                'customer_phone' => '07788 123456',
                'customer_address' => '12 Willow Grove',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS8 2NE',
                'latitude' => 53.8200,
                'longitude' => -1.5100,
                'preferred_date' => now()->subDays(2),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'notes' => 'Completed full habitation check.',
                'total_amount' => 260.00,
                'deposit_amount' => 260.00,
                'payment_status' => 'captured',
                'status' => 'completed',
            ]);
            BookingItem::create([
                'booking_id' => $bookingTom1->id,
                'service_id' => $habitationCheck->id,
                'price_at_booking' => 260.00,
            ]);
            Vehicle::create([
                'booking_id' => $bookingTom1->id,
                'vehicle_type' => 'motorhome',
                'make' => 'Swift',
                'model' => 'Kon-tiki 649',
                'year' => '2021',
                'registration_number' => 'SW21 LKD',
                'current_location_type' => 'home',
            ]);
            $jobTom1 = Job::create([
                'booking_id' => $bookingTom1->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'completed',
                'accepted_at' => now()->subDays(3),
                'started_at' => now()->subDays(2)->setTime(9, 0),
                'completed_at' => now()->subDays(2)->setTime(12, 15),
                'engineer_notes' => 'Completed full check. All appliances operational and passed gas tightness test.',
            ]);
            Earning::create([
                'engineer_id' => $tomEngineer->id,
                'job_id' => $jobTom1->id,
                'gross_amount' => 260.00,
                'platform_fee' => 39.00, // 15% platform fee
                'net_amount' => 221.00,
                'status' => 'available',
            ]);
            Review::create([
                'job_id' => $jobTom1->id,
                'engineer_id' => $tomEngineer->id,
                'token' => Str::random(60),
                'overall_rating' => 5,
                'punctuality_rating' => 5,
                'quality_rating' => 5,
                'communication_rating' => 5,
                'comment' => 'Tom arrived right on schedule and carried out a very thorough damp and gas check. Clear certificate issued on site.',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ]);
            $insp1 = InspectionFormResolver::resolveForJob($jobTom1);
            if ($insp1) {
                $insp1->update(['status' => 'submitted', 'mileage' => '14200']);
            }

            // F. Completed Job 2 (Under "Completed (4)" tab)
            $bookingTom2 = Booking::create([
                'reference' => 'MCS-2026-TM502',
                'customer_name' => 'Claire Pemberton',
                'customer_email' => 'claire.pemberton@example.com',
                'customer_phone' => '07799 443322',
                'customer_address' => '27 High Street',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS2 9JT',
                'latitude' => 53.8050,
                'longitude' => -1.5450,
                'preferred_date' => now()->subDays(5),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'total_amount' => 260.00,
                'deposit_amount' => 260.00,
                'payment_status' => 'captured',
                'status' => 'completed',
            ]);
            BookingItem::create([
                'booking_id' => $bookingTom2->id,
                'service_id' => $habitationCheck->id,
                'price_at_booking' => 260.00,
            ]);
            Vehicle::create([
                'booking_id' => $bookingTom2->id,
                'vehicle_type' => 'motorhome',
                'make' => 'Auto-Trail',
                'model' => 'Delaware',
                'year' => '2023',
                'registration_number' => 'AT23 DEL',
                'current_location_type' => 'home',
            ]);
            $jobTom2 = Job::create([
                'booking_id' => $bookingTom2->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'completed',
                'accepted_at' => now()->subDays(6),
                'started_at' => now()->subDays(5)->setTime(8, 30),
                'completed_at' => now()->subDays(5)->setTime(11, 45),
                'engineer_notes' => 'Identified minor seal ingress near rooflight; resealed with non-drying mastic.',
            ]);
            Earning::create([
                'engineer_id' => $tomEngineer->id,
                'job_id' => $jobTom2->id,
                'gross_amount' => 260.00,
                'platform_fee' => 39.00,
                'net_amount' => 221.00,
                'status' => 'available',
            ]);
            Review::create([
                'job_id' => $jobTom2->id,
                'engineer_id' => $tomEngineer->id,
                'token' => Str::random(60),
                'overall_rating' => 5,
                'punctuality_rating' => 5,
                'quality_rating' => 5,
                'communication_rating' => 5,
                'comment' => 'Tom did a sterling job on our annual habitation service. Identified a slight damp ingress near the rear skylight before it caused real damage. Highly recommend!',
                'is_published' => true,
                'published_at' => now()->subDays(5),
            ]);
            $insp2 = InspectionFormResolver::resolveForJob($jobTom2);
            if ($insp2) {
                $insp2->update(['status' => 'submitted', 'mileage' => '8900']);
            }

            // G. Completed Job 3 (Under "Completed (4)" tab)
            $bookingTom3 = Booking::create([
                'reference' => 'MCS-2026-TM503',
                'customer_name' => 'Arthur Dent',
                'customer_email' => 'arthur.dent@example.com',
                'customer_phone' => '07733 998877',
                'customer_address' => '5 Moor Road, Ilkley',
                'customer_city' => 'Leeds',
                'customer_postcode' => 'LS29 9AA',
                'latitude' => 53.9250,
                'longitude' => -1.8250,
                'preferred_date' => now()->subDays(10),
                'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
                'total_amount' => 130.00,
                'deposit_amount' => 130.00,
                'payment_status' => 'captured',
                'status' => 'completed',
            ]);
            BookingItem::create([
                'booking_id' => $bookingTom3->id,
                'service_id' => $gasSafety->id,
                'price_at_booking' => 130.00,
            ]);
            Vehicle::create([
                'booking_id' => $bookingTom3->id,
                'vehicle_type' => 'motorhome',
                'make' => 'Roller Team',
                'model' => 'Zefiro 675',
                'year' => '2022',
                'registration_number' => 'RT22 ZEF',
                'current_location_type' => 'home',
            ]);
            $jobTom3 = Job::create([
                'booking_id' => $bookingTom3->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'completed',
                'accepted_at' => now()->subDays(11),
                'started_at' => now()->subDays(10)->setTime(13, 0),
                'completed_at' => now()->subDays(10)->setTime(14, 30),
                'engineer_notes' => 'LPG soundness test passed. Burner clean on Truma boiler.',
            ]);
            Earning::create([
                'engineer_id' => $tomEngineer->id,
                'job_id' => $jobTom3->id,
                'gross_amount' => 130.00,
                'platform_fee' => 19.50,
                'net_amount' => 110.50,
                'status' => 'available',
            ]);
            Review::create([
                'job_id' => $jobTom3->id,
                'engineer_id' => $tomEngineer->id,
                'token' => Str::random(60),
                'overall_rating' => 5,
                'punctuality_rating' => 5,
                'quality_rating' => 5,
                'communication_rating' => 5,
                'comment' => 'Polite, prompt, and gave great advice on battery and gas maintenance.',
                'is_published' => true,
                'published_at' => now()->subDays(10),
            ]);
            $insp3 = InspectionFormResolver::resolveForJob($jobTom3);
            if ($insp3) {
                $insp3->update(['status' => 'submitted', 'mileage' => '11300']);
            }

            // H. Completed Job 4 (Under "Completed (4)" tab)
            $bookingTom4 = Booking::create([
                'reference' => 'MCS-2026-TM504',
                'customer_name' => 'Fiona Gallagher',
                'customer_email' => 'fiona.gallagher@example.com',
                'customer_phone' => '07755 667788',
                'customer_address' => '8 Victoria Promenade',
                'customer_city' => 'Harrogate',
                'customer_postcode' => 'HG1 5EE',
                'latitude' => 53.9900,
                'longitude' => -1.5400,
                'preferred_date' => now()->subDays(14),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'total_amount' => 180.00,
                'deposit_amount' => 180.00,
                'payment_status' => 'captured',
                'status' => 'completed',
            ]);
            BookingItem::create([
                'booking_id' => $bookingTom4->id,
                'service_id' => $dampCheck->id,
                'price_at_booking' => 180.00,
            ]);
            Vehicle::create([
                'booking_id' => $bookingTom4->id,
                'vehicle_type' => 'motorhome',
                'make' => 'Bailey',
                'model' => 'Autograph 79-4',
                'year' => '2022',
                'registration_number' => 'BL22 XYZ',
                'current_location_type' => 'home',
            ]);
            $jobTom4 = Job::create([
                'booking_id' => $bookingTom4->id,
                'engineer_id' => $tomEngineer->id,
                'status' => 'completed',
                'accepted_at' => now()->subDays(15),
                'started_at' => now()->subDays(14)->setTime(9, 30),
                'completed_at' => now()->subDays(14)->setTime(11, 45),
                'engineer_notes' => 'Pinless damp survey completed. All zones < 12%. Window rubber conditioning advised.',
            ]);
            Earning::create([
                'engineer_id' => $tomEngineer->id,
                'job_id' => $jobTom4->id,
                'gross_amount' => 180.00,
                'platform_fee' => 27.00,
                'net_amount' => 153.00,
                'status' => 'available',
            ]);
            Review::create([
                'job_id' => $jobTom4->id,
                'engineer_id' => $tomEngineer->id,
                'token' => Str::random(60),
                'overall_rating' => 5,
                'punctuality_rating' => 5,
                'quality_rating' => 5,
                'communication_rating' => 5,
                'comment' => 'Thorough inspection, found a hairline window seal split before water ingress occurred. Top technician.',
                'is_published' => true,
                'published_at' => now()->subDays(14),
            ]);
            $insp4 = InspectionFormResolver::resolveForJob($jobTom4);
            if ($insp4) {
                $insp4->update(['status' => 'submitted', 'mileage' => '16400']);
            }

            // I. Declined Job (Declined Offer for realistic Acceptance Rate)
            $bookingTomDeclined = Booking::create([
                'reference' => 'MCS-2026-TM099',
                'customer_name' => 'Alan Davies',
                'customer_email' => 'alan.davies@example.com',
                'customer_phone' => '07711 223344',
                'customer_address' => '19 The Mount',
                'customer_city' => 'York',
                'customer_postcode' => 'YO24 1BN',
                'latitude' => 53.9550,
                'longitude' => -1.0950,
                'preferred_date' => now()->subDays(6),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'total_amount' => 195.00,
                'deposit_amount' => 50.00,
                'payment_status' => 'cancelled',
                'status' => 'cancelled',
            ]);
            BookingItem::create([
                'booking_id' => $bookingTomDeclined->id,
                'service_id' => $caravanService->id,
                'price_at_booking' => 195.00,
            ]);
            Vehicle::create([
                'booking_id' => $bookingTomDeclined->id,
                'vehicle_type' => 'caravan',
                'make' => 'Coachman',
                'model' => 'VIP 575',
                'year' => '2020',
                'registration_number' => 'CM20 VIP',
                'current_location_type' => 'home',
            ]);
            Job::create([
                'booking_id' => $bookingTomDeclined->id,
                'engineer_id' => null,
                'declined_by_engineer_id' => $tomEngineer->id,
                'status' => 'declined',
                'decline_reason' => 'Outside maximum callout radius for same-day schedule.',
            ]);

            // J. Approved Payout Record for Tom Mitchell
            $bankMethod = $tomEngineer->paymentMethods()->first();
            if ($bankMethod) {
                PayoutRequest::create([
                    'engineer_id' => $tomEngineer->id,
                    'payment_method_id' => $bankMethod->id,
                    'reference_number' => 'WD-2026-TM001',
                    'amount' => 250.00,
                    'status' => 'approved',
                    'admin_notes' => 'BACS batch transfer reference MCS-77491.',
                    'processed_at' => now()->subDays(4),
                ]);
            }
        }

        // 5. Sarah Jenkins Published Review
        if ($sarahEngineer) {
            $bookingSarah = Booking::create([
                'reference' => 'MCS-2026-SJ301',
                'customer_name' => 'Martin Bradley',
                'customer_email' => 'martin.bradley@example.com',
                'customer_phone' => '07711 778899',
                'customer_address' => '9 Bridgewater Basin',
                'customer_city' => 'Manchester',
                'customer_postcode' => 'M15 4PB',
                'latitude' => 53.4750,
                'longitude' => -2.2550,
                'preferred_date' => now()->subDays(7),
                'preferred_time_slot' => 'Morning (08:00 - 12:00)',
                'total_amount' => 260.00,
                'deposit_amount' => 260.00,
                'payment_status' => 'captured',
                'status' => 'completed',
            ]);

            BookingItem::create([
                'booking_id' => $bookingSarah->id,
                'service_id' => $habitationCheck->id,
                'price_at_booking' => 260.00,
            ]);

            Vehicle::create([
                'booking_id' => $bookingSarah->id,
                'vehicle_type' => 'caravan',
                'make' => 'Bailey',
                'model' => 'Pegasus Grande',
                'year' => '2020',
                'registration_number' => 'BA20 PEG',
                'current_location_type' => 'storage_facility',
            ]);

            $jobSarah = Job::create([
                'booking_id' => $bookingSarah->id,
                'engineer_id' => $sarahEngineer->id,
                'status' => 'completed',
                'completed_at' => now()->subDays(7),
            ]);

            Review::create([
                'job_id' => $jobSarah->id,
                'engineer_id' => $sarahEngineer->id,
                'token' => Str::random(60),
                'overall_rating' => 5,
                'punctuality_rating' => 5,
                'quality_rating' => 5,
                'communication_rating' => 5,
                'comment' => 'Sarah carried out a full electrical check and habitation service. Found and fixed a loose battery terminal within minutes. Excellent communication throughout.',
                'is_published' => true,
                'published_at' => now()->subDays(6),
            ]);
        }

        // 6. Mark Robinson Published Review
        if ($markEngineer) {
            $bookingMark = Booking::create([
                'reference' => 'MCS-2026-MR204',
                'customer_name' => 'Richard Evans',
                'customer_email' => 'richard.evans@example.com',
                'customer_phone' => '07755 332211',
                'customer_address' => '34 Sutton Coldfield Road',
                'customer_city' => 'Birmingham',
                'customer_postcode' => 'B73 5HG',
                'latitude' => 52.5600,
                'longitude' => -1.8200,
                'preferred_date' => now()->subDays(10),
                'preferred_time_slot' => 'Afternoon (12:00 - 16:00)',
                'total_amount' => 195.00,
                'deposit_amount' => 195.00,
                'payment_status' => 'captured',
                'status' => 'completed',
            ]);

            BookingItem::create([
                'booking_id' => $bookingMark->id,
                'service_id' => $habitationCheck->id,
                'price_at_booking' => 195.00,
            ]);

            Vehicle::create([
                'booking_id' => $bookingMark->id,
                'vehicle_type' => 'caravan',
                'make' => 'Lunar',
                'model' => 'Clubman SB',
                'year' => '2019',
                'registration_number' => 'LU19 CLB',
                'current_location_type' => 'home',
            ]);

            $jobMark = Job::create([
                'booking_id' => $bookingMark->id,
                'engineer_id' => $markEngineer->id,
                'status' => 'completed',
                'completed_at' => now()->subDays(10),
            ]);

            Review::create([
                'job_id' => $jobMark->id,
                'engineer_id' => $markEngineer->id,
                'token' => Str::random(60),
                'overall_rating' => 5,
                'punctuality_rating' => 5,
                'quality_rating' => 5,
                'communication_rating' => 5,
                'comment' => 'First time using MCS Network and Mark was brilliant. Sorted our fridge gas ignition issue effortlessly and walked us through the winterisation steps. Will definitely book again next year.',
                'is_published' => true,
                'published_at' => now()->subDays(9),
            ]);
        }

        // 7. Synchronize Live Dynamic Performance Metrics for All Seeded Engineers
        foreach (Engineer::all() as $eng) {
            $eng->syncPerformanceMetrics();
        }
    }
}
