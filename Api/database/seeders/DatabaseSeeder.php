<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\MaintenanceRequest;
use App\Models\MemberProfile;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * ==========================================================
 * DatabaseSeeder
 * ==========================================================
 * Seeds the database with realistic test data for development.
 *
 * Default accounts:
 *   Admin:  admin@residential.com  / password123
 *   Member: member@residential.com / password123
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Create Admin User ───────────────────────
        $admin = User::create([
            'name'     => 'System Admin',
            'email'    => 'admin@residential.com',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
            'phone'    => '+201234567890',
            'is_active' => true,
        ]);

        // ─── Create Member Users with Profiles ───────
        $members = [];

        $memberData = [
            [
                'name' => 'Ahmed Hassan', 'email' => 'ahmed@residential.com',
                'phone' => '+201111111111', 'unit' => 'A-101', 'building' => 'Building A',
                'floor' => 1, 'family' => 4,
            ],
            [
                'name' => 'Sara Mohamed', 'email' => 'sara@residential.com',
                'phone' => '+201222222222', 'unit' => 'A-202', 'building' => 'Building A',
                'floor' => 2, 'family' => 3,
            ],
            [
                'name' => 'Omar Ali', 'email' => 'omar@residential.com',
                'phone' => '+201333333333', 'unit' => 'B-101', 'building' => 'Building B',
                'floor' => 1, 'family' => 2,
            ],
            [
                'name' => 'Fatma Ibrahim', 'email' => 'fatma@residential.com',
                'phone' => '+201444444444', 'unit' => 'B-301', 'building' => 'Building B',
                'floor' => 3, 'family' => 5,
            ],
            [
                'name' => 'Khaled Youssef', 'email' => 'khaled@residential.com',
                'phone' => '+201555555555', 'unit' => 'C-102', 'building' => 'Building C',
                'floor' => 1, 'family' => 3,
            ],
            [
                'name' => 'Nour Samir', 'email' => 'nour@residential.com',
                'phone' => '+201666666666', 'unit' => 'C-201', 'building' => 'Building C',
                'floor' => 2, 'family' => 2,
            ],
            [
                'name' => 'Hassan Mahmoud', 'email' => 'hassan@residential.com',
                'phone' => '+201777777777', 'unit' => 'A-303', 'building' => 'Building A',
                'floor' => 3, 'family' => 4,
            ],
            [
                'name' => 'Mona Adel', 'email' => 'mona@residential.com',
                'phone' => '+201888888888', 'unit' => 'B-202', 'building' => 'Building B',
                'floor' => 2, 'family' => 1,
            ],
        ];

        // Also create the default "member" user
        $defaultMember = User::create([
            'name'     => 'Test Member',
            'email'    => 'member@residential.com',
            'password' => Hash::make('password123'),
            'role'     => 'member',
            'phone'    => '+201000000000',
            'is_active' => true,
        ]);

        MemberProfile::create([
            'user_id'           => $defaultMember->id,
            'unit_number'       => 'A-001',
            'building'          => 'Building A',
            'floor'             => 0,
            'national_id'       => '29001010000001',
            'family_members'    => 3,
            'membership_status' => 'active',
            'move_in_date'      => '2024-01-01',
        ]);
        $members[] = $defaultMember;

        foreach ($memberData as $data) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make('password123'),
                'role'     => 'member',
                'phone'    => $data['phone'],
                'is_active' => true,
            ]);

            MemberProfile::create([
                'user_id'           => $user->id,
                'unit_number'       => $data['unit'],
                'building'          => $data['building'],
                'floor'             => $data['floor'],
                'national_id'       => '2900101000000' . $user->id,
                'family_members'    => $data['family'],
                'membership_status' => 'active',
                'move_in_date'      => '2024-0' . rand(1, 9) . '-01',
            ]);

            $members[] = $user;
        }

        // ─── Create Subscriptions ────────────────────
        $subscriptionTypes = ['monthly', 'quarterly', 'yearly'];
        $amounts = ['monthly' => 500, 'quarterly' => 1400, 'yearly' => 5000];

        foreach ($members as $index => $member) {
            $type = $subscriptionTypes[$index % 3];
            $startDate = now()->subMonths(rand(1, 6));

            $endDate = match ($type) {
                'monthly'   => (clone $startDate)->addMonth(),
                'quarterly' => (clone $startDate)->addMonths(3),
                'yearly'    => (clone $startDate)->addYear(),
            };

            $subscription = Subscription::create([
                'user_id'    => $member->id,
                'type'       => $type,
                'amount'     => $amounts[$type],
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
                'status'     => $endDate->isFuture() ? 'active' : 'expired',
            ]);

            // ─── Create Payments ─────────────────────
            $paymentMethods = ['cash', 'bank_transfer', 'online', 'check'];

            Payment::create([
                'user_id'         => $member->id,
                'subscription_id' => $subscription->id,
                'amount'          => $amounts[$type],
                'payment_date'    => $startDate->toDateString(),
                'payment_method'  => $paymentMethods[array_rand($paymentMethods)],
                'status'          => 'paid',
                'receipt_number'  => 'RCP-' . now()->format('Ymd') . '-' . strtoupper(substr(md5($member->id . $index), 0, 6)),
            ]);

            // Some members have pending payments
            if ($index % 3 === 0) {
                Payment::create([
                    'user_id'         => $member->id,
                    'subscription_id' => $subscription->id,
                    'amount'          => $amounts[$type],
                    'payment_date'    => now()->toDateString(),
                    'payment_method'  => 'cash',
                    'status'          => 'pending',
                    'receipt_number'  => 'RCP-' . now()->format('Ymd') . '-P' . strtoupper(substr(md5($member->id), 0, 5)),
                ]);
            }
        }

        // ─── Create Maintenance Requests ─────────────
        $maintenanceData = [
            ['title' => 'Water leak in bathroom', 'category' => 'plumbing', 'priority' => 'high', 'status' => 'pending'],
            ['title' => 'Elevator not working', 'category' => 'elevator', 'priority' => 'urgent', 'status' => 'in_progress'],
            ['title' => 'Broken light in hallway', 'category' => 'electrical', 'priority' => 'medium', 'status' => 'completed'],
            ['title' => 'Crack in wall', 'category' => 'structural', 'priority' => 'high', 'status' => 'pending'],
            ['title' => 'Parking area needs cleaning', 'category' => 'cleaning', 'priority' => 'low', 'status' => 'completed'],
            ['title' => 'AC unit malfunctioning', 'category' => 'electrical', 'priority' => 'medium', 'status' => 'in_progress'],
        ];

        foreach ($maintenanceData as $index => $data) {
            MaintenanceRequest::create([
                'user_id'     => $members[$index % count($members)]->id,
                'title'       => $data['title'],
                'description' => 'Detailed description for: ' . $data['title'],
                'category'    => $data['category'],
                'priority'    => $data['priority'],
                'status'      => $data['status'],
                'location'    => 'Building ' . chr(65 + ($index % 3)) . ', Floor ' . ($index + 1),
                'admin_notes' => $data['status'] !== 'pending' ? 'Admin is reviewing this request.' : null,
                'resolved_at' => $data['status'] === 'completed' ? now()->subDays(rand(1, 10))->toDateString() : null,
            ]);
        }

        // ─── Create Complaints ───────────────────────
        $complaintData = [
            ['subject' => 'Loud music at night', 'category' => 'noise', 'status' => 'open'],
            ['subject' => 'Unauthorized parking', 'category' => 'parking', 'status' => 'under_review'],
            ['subject' => 'Garbage not collected', 'category' => 'cleanliness', 'status' => 'resolved'],
            ['subject' => 'Broken entrance gate', 'category' => 'security', 'status' => 'open'],
            ['subject' => 'Neighbor blocking stairway', 'category' => 'neighbor_dispute', 'status' => 'closed'],
        ];

        foreach ($complaintData as $index => $data) {
            Complaint::create([
                'user_id'        => $members[$index % count($members)]->id,
                'subject'        => $data['subject'],
                'description'    => 'Detailed description for: ' . $data['subject'],
                'category'       => $data['category'],
                'status'         => $data['status'],
                'admin_response' => $data['status'] !== 'open' ? 'We are looking into this matter.' : null,
                'resolved_at'    => $data['status'] === 'resolved' ? now()->subDays(rand(1, 5))->toDateString() : null,
            ]);
        }

        // ─── Create Notifications ────────────────────
        // Broadcast notification
        Notification::create([
            'user_id'      => null,
            'title'        => 'Welcome to Residential Association',
            'message'      => 'Welcome to our management system! Please keep your subscription active.',
            'type'         => 'announcement',
            'is_broadcast' => true,
        ]);

        Notification::create([
            'user_id'      => null,
            'title'        => 'Monthly Meeting Reminder',
            'message'      => 'The monthly association meeting will be held on the 15th at 7 PM.',
            'type'         => 'info',
            'is_broadcast' => true,
        ]);

        // Targeted notifications
        foreach ($members as $index => $member) {
            if ($index % 2 === 0) {
                Notification::create([
                    'user_id'      => $member->id,
                    'title'        => 'Payment Reminder',
                    'message'      => 'Your subscription payment is due. Please pay before the end of the month.',
                    'type'         => 'payment_reminder',
                    'is_broadcast' => false,
                ]);
            }
        }

        // ─── Output Summary ──────────────────────────
        echo "=== Database Seeded Successfully ===\n";
        echo "Admin:  admin@residential.com / password123\n";
        echo "Member: member@residential.com / password123\n";
        echo "Total members: " . count($members) . "\n";
    }
}
