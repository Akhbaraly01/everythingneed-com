<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo data for the canonical customer workspaces.
 *
 * The public catalogues and the account pages are seeded independently, so a
 * fresh demo account would otherwise show "No orders / bookings / tickets".
 * Everything here is idempotent (keyed by a stable natural id) so running the
 * seeder repeatedly never duplicates rows on a developer machine.
 */
class CustomerWorkspaceDemoSeeder extends Seeder
{
    private const EMAILS = [
        'customer@everythingneed.com',
        'user@everythingneed.com',
    ];

    public function run(): void
    {
        foreach (self::EMAILS as $email) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            $this->seedAddresses($user->id);
            $this->seedBookings($user->id);
            $this->seedApplications($user->id);
            $this->seedReviews($user->id);
            $this->seedTickets($user->id);
            $this->seedWallet($user->id);
        }
    }

    private function seedAddresses(string $userId): void
    {
        $rows = [
            ['12 Independence Avenue', 'Accra', 'Greater Accra', 'GA-123', 'GH', true],
            ['45 Oxford Street', 'Accra', 'Greater Accra', 'GA-204', 'GH', false],
        ];

        foreach ($rows as [$line1, $city, $region, $postal, $country, $default]) {
            if (DB::table('addresses')->where('user_id', $userId)->where('line1', $line1)->exists()) {
                continue;
            }

            DB::table('addresses')->insert([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'line1' => $line1,
                'city' => $city,
                'region' => $region,
                'postal_code' => $postal,
                'country' => $country,
                'is_default' => $default,
                'created_at' => now()->subDays(12),
                'updated_at' => now()->subDays(12),
            ]);
        }
    }

    private function seedBookings(string $userId): void
    {
        $hotelId = DB::table('hotels')->whereNull('deleted_at')->value('id');
        $serviceId = DB::table('service_definitions')->whereNull('deleted_at')->value('id');

        $rows = [
            ['hotel', $hotelId, [
                'title' => 'Deluxe Room — 2 nights',
                'scheduled_date' => now()->addDays(9)->toDateString(),
                'scheduled_time' => '14:00',
                'guests' => 2,
            ], 'confirmed'],
            ['flight', null, [
                'title' => 'Accra → London (EN-204)',
                'scheduled_date' => now()->addDays(21)->toDateString(),
                'scheduled_time' => '23:10',
                'passengers' => 1,
            ], 'confirmed'],
            ['building', $serviceId, [
                'title' => 'Home cleaning — deep clean',
                'scheduled_date' => now()->subDays(4)->toDateString(),
                'scheduled_time' => '09:00',
            ], 'completed'],
        ];

        foreach ($rows as [$type, $serviceIdValue, $details, $status]) {
            $marker = $details['title'];
            $exists = DB::table('bookings')
                ->where('user_id', $userId)
                ->where('service_type', $type)
                ->where('details->title', $marker)
                ->exists();
            if ($exists) {
                continue;
            }

            DB::table('bookings')->insert([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'service_type' => $type,
                'service_id' => $serviceIdValue,
                'details' => json_encode($details),
                'status' => $status,
                'created_at' => now()->subDays(5),
                'updated_at' => now()->subDays(5),
            ]);
        }
    }

    private function seedApplications(string $userId): void
    {
        $jobs = DB::table('job_posts')->whereNull('deleted_at')->orderBy('created_at')->limit(2)->pluck('id');
        if ($jobs->isEmpty()) {
            return;
        }

        foreach ($jobs as $index => $jobId) {
            if (DB::table('job_applications')->where('user_id', $userId)->where('job_post_id', $jobId)->exists()) {
                continue;
            }

            DB::table('job_applications')->insert([
                'id' => Str::uuid(),
                'job_post_id' => $jobId,
                'user_id' => $userId,
                'cover_letter' => $index === 0
                    ? 'I have hands-on experience in this role and would love to contribute to your team.'
                    : 'My background matches the requirements and I am available to start immediately.',
                'status' => $index === 0 ? 'reviewed' : 'pending',
                'created_at' => now()->subDays(6 - $index),
                'updated_at' => now()->subDays(6 - $index),
            ]);
        }

        $task = DB::table('task_posts')->whereNull('deleted_at')->orderBy('created_at')->value('id');
        if ($task && ! DB::table('task_applications')->where('user_id', $userId)->where('task_post_id', $task)->exists()) {
            DB::table('task_applications')->insert([
                'id' => Str::uuid(),
                'task_post_id' => $task,
                'user_id' => $userId,
                'message' => 'I can complete this task within the deadline and have done similar work before.',
                'status' => 'pending',
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ]);
        }
    }

    private function seedReviews(string $userId): void
    {
        $productId = DB::table('products')
            ->whereNull('deleted_at')
            ->whereNotNull('slug')
            ->value('id');
        $courseId = DB::table('courses')->whereNull('deleted_at')->value('id');
        $hotelId = DB::table('hotels')->whereNull('deleted_at')->value('id');

        $rows = array_filter([
            $productId ? ['product', $productId, 'Great quality', 'Arrived on time and works exactly as described.', 5] : null,
            $courseId ? ['course', $courseId, 'Very practical', 'Clear lessons and useful examples — highly recommended.', 4] : null,
            $hotelId ? ['hotel', $hotelId, 'Comfortable stay', 'Friendly staff and a clean, quiet room.', 5] : null,
        ]);

        foreach ($rows as [$type, $entityId, $title, $comment, $rating]) {
            if (DB::table('reviews')
                ->where('user_id', $userId)
                ->where('reviewable_type', $type)
                ->where('reviewable_id', $entityId)
                ->exists()) {
                continue;
            }

            DB::table('reviews')->insert([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'reviewable_type' => $type,
                'reviewable_id' => $entityId,
                'rating' => $rating,
                'title' => $title,
                'comment' => $comment,
                'is_verified_purchase' => true,
                'helpful_count' => 0,
                'status' => 'approved',
                'created_at' => now()->subDays(8),
                'updated_at' => now()->subDays(8),
            ]);
        }
    }

    private function seedTickets(string $userId): void
    {
        $rows = [
            ['Delivery question', 'Can I change the delivery address after placing an order?', 'resolved'],
            ['Payment receipt', 'Please send me a receipt for my last purchase.', 'closed'],
        ];

        foreach ($rows as [$subject, $description, $status]) {
            if (DB::table('tickets')->where('user_id', $userId)->where('subject', $subject)->exists()) {
                continue;
            }

            DB::table('tickets')->insert([
                'id' => Str::uuid(),
                'user_id' => $userId,
                'ticket_number' => 'TKT-' . strtoupper(substr(md5($userId . $subject), 0, 10)),
                'subject' => $subject,
                'description' => $description,
                'priority' => 'medium',
                'status' => $status,
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(9),
            ]);
        }
    }

    private function seedWallet(string $userId): void
    {
        $walletId = DB::table('wallets')->where('user_id', $userId)->value('id');
        if (! $walletId) {
            return;
        }

        $transactions = [
            ['credit', 250.00, 250.00, 'DEMO-DEPOSIT-1', 'Wallet top-up'],
            ['debit', 40.00, 210.00, 'DEMO-PURCHASE-1', 'Marketplace purchase'],
            ['credit', 25.00, 235.00, 'DEMO-REFUND-1', 'Refund — cancelled order'],
        ];

        foreach ($transactions as [$type, $amount, $balanceAfter, $reference, $description]) {
            if (DB::table('wallet_transactions')->where('wallet_id', $walletId)->where('reference', $reference)->exists()) {
                continue;
            }

            DB::table('wallet_transactions')->insert([
                'id' => Str::uuid(),
                'wallet_id' => $walletId,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference' => $reference,
                'description' => $description,
                'created_at' => now()->subDays(7),
            ]);
        }

        DB::table('wallets')->where('id', $walletId)->update([
            'balance' => 235.00,
            'updated_at' => now(),
        ]);
    }
}
