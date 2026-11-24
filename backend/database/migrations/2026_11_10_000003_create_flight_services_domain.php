<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Flight Services domain — everything a modern air-travel system needs.
 *
 * Design notes:
 *  - Every new column on `flights` is nullable/defaulted so the existing
 *    Flight factory, the FlightBookingTest fixtures and the legacy
 *    /api/flights endpoints keep working unchanged.
 *  - Plain uuid columns + indexes (no FK constraints) match the rest of this
 *    codebase and keep migration order irrelevant.
 *  - Prices live in `flight_fares` (fare families). `flights.price` remains
 *    the legacy "from" price and is kept in sync by the seeder.
 *
 * Feature coverage: airports/nearby-airport groups, airlines + alliances,
 * aircraft/amenities, operating status + delay tracking, fare families with
 * baggage/change/refund rules, seat maps, ancillaries (baggage, meals,
 * lounge, insurance, wifi, transfers, hotels, cars, pets, sports equipment),
 * price alerts + price history (calendar + prediction), PNR orders with
 * multi-city segments, passengers/tickets/boarding passes, check-in,
 * cancellations/refunds, waitlists, loyalty accounts and miles ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->extendFlights();

        $this->createAirports();
        $this->createAirlines();
        $this->createFares();
        $this->createSeats();
        $this->createAncillaries();
        $this->createPriceAlerts();
        $this->createPriceHistory();
        $this->createOrders();
        $this->createOrderSegments();
        $this->createPassengers();
        $this->createOrderAncillaries();
        $this->createStatusUpdates();
        $this->createLoyaltyAccounts();
        $this->createLoyaltyTransactions();
        $this->createWaitlists();
        $this->createRefunds();
    }

    public function down(): void
    {
        foreach ([
            'flight_refunds', 'flight_waitlists', 'flight_loyalty_transactions',
            'flight_loyalty_accounts', 'flight_status_updates', 'flight_order_ancillaries',
            'flight_passengers', 'flight_order_segments', 'flight_orders',
            'flight_price_history', 'flight_price_alerts', 'flight_ancillaries',
            'flight_seats', 'flight_fares', 'airlines', 'airports',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('flights', function (Blueprint $table) {
            $table->dropColumn([
                'airline_code', 'airline_id', 'aircraft_type', 'aircraft_registration',
                'origin_airport_id', 'destination_airport_id', 'stops', 'via_airports',
                'origin_terminal', 'destination_terminal', 'gate', 'baggage_belt',
                'cabin_classes', 'amenities', 'carrier_alliance', 'operated_by',
                'codeshare', 'checked_baggage_kg', 'carry_on_kg', 'meals_included',
                'wifi_available', 'entertainment', 'power_outlets', 'carbon_kg',
                'on_time_percentage', 'taxes', 'currency', 'refundable', 'changeable',
                'change_fee', 'miles_earn_rate', 'status', 'check_in_opens_hours',
                'valid_from', 'valid_until', 'distance_km',
            ]);
        });
    }

    // ── flights extension ─────────────────────────────────────────────────

    private function extendFlights(): void
    {
        if (! Schema::hasTable('flights')) {
            return;
        }

        Schema::table('flights', function (Blueprint $table) {
            if (! Schema::hasColumn('flights', 'airline_code')) {
                $table->string('airline_code', 3)->nullable()->comment('IATA airline code');
            }
            if (! Schema::hasColumn('flights', 'airline_id')) {
                $table->uuid('airline_id')->nullable();
            }
            if (! Schema::hasColumn('flights', 'aircraft_type')) {
                $table->string('aircraft_type', 60)->nullable()->comment('A320neo, B787-9, ...');
            }
            if (! Schema::hasColumn('flights', 'aircraft_registration')) {
                $table->string('aircraft_registration', 20)->nullable();
            }
            if (! Schema::hasColumn('flights', 'origin_airport_id')) {
                $table->uuid('origin_airport_id')->nullable();
            }
            if (! Schema::hasColumn('flights', 'destination_airport_id')) {
                $table->uuid('destination_airport_id')->nullable();
            }
            if (! Schema::hasColumn('flights', 'stops')) {
                $table->unsignedSmallInteger('stops')->default(0);
            }
            if (! Schema::hasColumn('flights', 'via_airports')) {
                $table->json('via_airports')->nullable();
            }
            if (! Schema::hasColumn('flights', 'origin_terminal')) {
                $table->string('origin_terminal', 10)->nullable();
            }
            if (! Schema::hasColumn('flights', 'destination_terminal')) {
                $table->string('destination_terminal', 10)->nullable();
            }
            if (! Schema::hasColumn('flights', 'gate')) {
                $table->string('gate', 10)->nullable();
            }
            if (! Schema::hasColumn('flights', 'baggage_belt')) {
                $table->string('baggage_belt', 10)->nullable();
            }
            if (! Schema::hasColumn('flights', 'cabin_classes')) {
                $table->json('cabin_classes')->nullable();
            }
            if (! Schema::hasColumn('flights', 'amenities')) {
                $table->json('amenities')->nullable();
            }
            if (! Schema::hasColumn('flights', 'carrier_alliance')) {
                $table->string('carrier_alliance', 40)->nullable();
            }
            if (! Schema::hasColumn('flights', 'operated_by')) {
                $table->string('operated_by', 100)->nullable();
            }
            if (! Schema::hasColumn('flights', 'codeshare')) {
                $table->json('codeshare')->nullable();
            }
            if (! Schema::hasColumn('flights', 'checked_baggage_kg')) {
                $table->unsignedSmallInteger('checked_baggage_kg')->default(0);
            }
            if (! Schema::hasColumn('flights', 'carry_on_kg')) {
                $table->unsignedSmallInteger('carry_on_kg')->default(7);
            }
            if (! Schema::hasColumn('flights', 'meals_included')) {
                $table->boolean('meals_included')->default(false);
            }
            if (! Schema::hasColumn('flights', 'wifi_available')) {
                $table->boolean('wifi_available')->default(false);
            }
            if (! Schema::hasColumn('flights', 'entertainment')) {
                $table->boolean('entertainment')->default(false);
            }
            if (! Schema::hasColumn('flights', 'power_outlets')) {
                $table->boolean('power_outlets')->default(false);
            }
            if (! Schema::hasColumn('flights', 'carbon_kg')) {
                $table->decimal('carbon_kg', 8, 1)->nullable();
            }
            if (! Schema::hasColumn('flights', 'on_time_percentage')) {
                $table->unsignedSmallInteger('on_time_percentage')->nullable();
            }
            if (! Schema::hasColumn('flights', 'taxes')) {
                $table->decimal('taxes', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('flights', 'currency')) {
                $table->string('currency', 3)->default('USD');
            }
            if (! Schema::hasColumn('flights', 'refundable')) {
                $table->boolean('refundable')->default(false);
            }
            if (! Schema::hasColumn('flights', 'changeable')) {
                $table->boolean('changeable')->default(true);
            }
            if (! Schema::hasColumn('flights', 'change_fee')) {
                $table->decimal('change_fee', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('flights', 'miles_earn_rate')) {
                $table->decimal('miles_earn_rate', 5, 2)->default(1.00);
            }
            if (! Schema::hasColumn('flights', 'status')) {
                $table->string('status', 24)->default('scheduled');
            }
            if (! Schema::hasColumn('flights', 'check_in_opens_hours')) {
                $table->unsignedSmallInteger('check_in_opens_hours')->default(24);
            }
            if (! Schema::hasColumn('flights', 'valid_from')) {
                $table->date('valid_from')->nullable();
            }
            if (! Schema::hasColumn('flights', 'valid_until')) {
                $table->date('valid_until')->nullable();
            }
            if (! Schema::hasColumn('flights', 'distance_km')) {
                $table->unsignedInteger('distance_km')->nullable();
            }
        });

        // Indexes are created separately so re-running on a partially applied
        // database cannot fail on an existing index name.
        $this->addIndex('flights', 'airline_code');
        $this->addIndex('flights', 'origin_airport_id');
        $this->addIndex('flights', 'destination_airport_id');
        $this->addIndex('flights', 'status');
        $this->addIndex('flights', 'stops');
    }

    // ── reference data ────────────────────────────────────────────────────

    private function createAirports(): void
    {
        if (Schema::hasTable('airports')) {
            return;
        }

        Schema::create('airports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('iata_code', 3)->unique();
            $table->string('icao_code', 4)->nullable();
            $table->string('name', 160);
            $table->string('city', 100);
            $table->string('country', 100);
            $table->string('country_code', 2)->nullable();
            $table->string('timezone', 60)->nullable();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->string('nearby_group', 60)->nullable()->comment('Airports considered interchangeable for flexible search');
            $table->json('terminals')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('city');
            $table->index('country');
            $table->index('nearby_group');
            $table->index('is_active');
        });
    }

    private function createAirlines(): void
    {
        if (Schema::hasTable('airlines')) {
            return;
        }

        Schema::create('airlines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('iata_code', 3)->unique();
            $table->string('icao_code', 4)->nullable();
            $table->string('name', 120);
            $table->string('country', 100)->nullable();
            $table->string('alliance', 40)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('loyalty_programme', 100)->nullable();
            $table->json('baggage_policy')->nullable();
            $table->decimal('rating', 3, 2)->nullable();
            $table->boolean('is_low_cost')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('alliance');
            $table->index('is_active');
        });
    }

    // ── offers ────────────────────────────────────────────────────────────

    private function createFares(): void
    {
        if (Schema::hasTable('flight_fares')) {
            return;
        }

        Schema::create('flight_fares', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('flight_id');
            $table->string('code', 30)->comment('BASIC, STANDARD, FLEX, BUSINESS_SAVER, ...');
            $table->string('name', 100);
            $table->string('cabin_class', 30)->default('economy');
            $table->text('description')->nullable();
            $table->decimal('base_price', 10, 2);
            $table->decimal('taxes', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->unsignedSmallInteger('checked_baggage_kg')->default(0);
            $table->unsignedSmallInteger('carry_on_kg')->default(7);
            $table->boolean('seat_selection_included')->default(false);
            $table->boolean('meal_included')->default(false);
            $table->boolean('priority_boarding')->default(false);
            $table->boolean('lounge_access')->default(false);
            $table->boolean('refundable')->default(false);
            $table->boolean('changeable')->default(false);
            $table->decimal('change_fee', 10, 2)->default(0);
            $table->decimal('cancellation_fee', 10, 2)->default(0);
            $table->decimal('miles_multiplier', 5, 2)->default(1.00);
            $table->unsignedInteger('seats_left')->default(0);
            $table->json('amenities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['flight_id', 'code']);
            $table->index('cabin_class');
            $table->index('total_price');
            $table->index('is_active');
        });
    }

    private function createSeats(): void
    {
        if (Schema::hasTable('flight_seats')) {
            return;
        }

        Schema::create('flight_seats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('flight_id');
            $table->string('seat_number', 6);
            $table->unsignedSmallInteger('seat_row');
            $table->string('seat_column', 2);
            $table->string('cabin_class', 30)->default('economy');
            $table->string('seat_type', 30)->default('middle')
                ->comment('window, aisle, middle, exit_row, extra_legroom, bassinet');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 20)->default('available')
                ->comment('available, held, occupied, blocked');
            $table->json('characteristics')->nullable();
            $table->timestamp('held_until')->nullable();
            $table->timestamps();

            $table->unique(['flight_id', 'seat_number']);
            $table->index('cabin_class');
            $table->index('status');
        });
    }

    private function createAncillaries(): void
    {
        if (Schema::hasTable('flight_ancillaries')) {
            return;
        }

        Schema::create('flight_ancillaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('flight_id')->nullable()->comment('null = available on every flight');
            $table->string('type', 40)->comment('baggage, meal, seat, lounge, insurance, wifi, priority, transfer, hotel, car, pet, sports, fast_track, carbon_offset');
            $table->string('code', 60);
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('unit', 30)->default('per_passenger')
                ->comment('per_passenger, per_booking, per_segment, per_kg, per_night, per_day');
            $table->unsignedSmallInteger('max_quantity')->default(9);
            $table->json('metadata')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('type');
            $table->index('flight_id');
            $table->index('is_active');
        });
    }

    private function createPriceAlerts(): void
    {
        if (Schema::hasTable('flight_price_alerts')) {
            return;
        }

        Schema::create('flight_price_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('origin', 3)->nullable();
            $table->string('destination', 3)->nullable();
            $table->date('depart_from')->nullable();
            $table->date('depart_to')->nullable();
            $table->date('return_date')->nullable();
            $table->string('trip_type', 20)->default('one_way');
            $table->string('cabin_class', 30)->default('economy');
            $table->unsignedSmallInteger('passengers')->default(1);
            $table->decimal('target_price', 10, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->boolean('include_nearby_airports')->default(false);
            $table->boolean('notify_email')->default(true);
            $table->boolean('notify_in_app')->default(true);
            $table->boolean('is_active')->default(true);
            $table->decimal('last_price', 10, 2)->nullable();
            $table->decimal('lowest_seen_price', 10, 2)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('user_id');
            $table->index(['origin', 'destination']);
            $table->index('is_active');
        });
    }

    private function createPriceHistory(): void
    {
        if (Schema::hasTable('flight_price_history')) {
            return;
        }

        Schema::create('flight_price_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('flight_id')->nullable();
            $table->string('origin', 3);
            $table->string('destination', 3);
            $table->date('travel_date');
            $table->string('cabin_class', 30)->default('economy');
            $table->decimal('lowest_price', 10, 2);
            $table->decimal('average_price', 10, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->unsignedSmallInteger('seats_left')->nullable();
            $table->date('recorded_on');
            $table->timestamps();

            $table->index(['origin', 'destination', 'travel_date']);
            $table->index('flight_id');
            $table->index('recorded_on');
        });
    }

    // ── orders / PNR lifecycle ────────────────────────────────────────────

    private function createOrders(): void
    {
        if (Schema::hasTable('flight_orders')) {
            return;
        }

        Schema::create('flight_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('pnr', 8)->unique()->comment('6-char IATA-style booking reference');
            $table->uuid('user_id');
            $table->string('trip_type', 20)->default('one_way')
                ->comment('one_way, return, multi_city');
            $table->string('status', 30)->default('pending')
                ->comment('pending, payment_pending, confirmed, ticketed, checked_in, completed, cancelled, refunded, expired');
            $table->string('payment_status', 24)->default('unpaid');
            $table->string('payment_reference', 100)->nullable();
            $table->string('contact_email', 160);
            $table->string('contact_phone', 40)->nullable();
            $table->string('origin', 3)->nullable();
            $table->string('destination', 3)->nullable();
            $table->date('departure_date')->nullable();
            $table->date('return_date')->nullable();
            $table->string('cabin_class', 30)->default('economy');
            $table->unsignedSmallInteger('passenger_count')->default(1);
            $table->string('currency', 3)->default('USD');
            $table->decimal('fare_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('ancillary_total', 12, 2)->default(0);
            $table->decimal('seat_total', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->unsignedInteger('miles_used')->default(0);
            $table->unsignedInteger('miles_earned')->default(0);
            $table->string('promo_code', 40)->nullable();
            $table->string('loyalty_account', 60)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('ticketed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('user_id');
            $table->index('status');
            $table->index('departure_date');
            $table->index('contact_email');
        });
    }

    private function createOrderSegments(): void
    {
        if (Schema::hasTable('flight_order_segments')) {
            return;
        }

        Schema::create('flight_order_segments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('flight_id');
            $table->uuid('fare_id')->nullable();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->date('travel_date');
            $table->string('cabin_class', 30)->default('economy');
            $table->string('fare_code', 30)->nullable();
            $table->decimal('base_price', 10, 2)->default(0);
            $table->decimal('taxes', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2)->default(0);
            $table->string('status', 24)->default('confirmed')
                ->comment('confirmed, changed, cancelled, flown, delayed');
            $table->string('origin', 3)->nullable();
            $table->string('destination', 3)->nullable();
            $table->string('departure_time', 8)->nullable();
            $table->string('arrival_time', 8)->nullable();
            $table->string('flight_number', 12)->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('flight_id');
            $table->index('travel_date');
        });
    }

    private function createPassengers(): void
    {
        if (Schema::hasTable('flight_passengers')) {
            return;
        }

        Schema::create('flight_passengers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->string('passenger_type', 16)->default('adult')
                ->comment('adult, child, infant');
            $table->string('title', 10)->nullable();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->string('passport_number', 40)->nullable();
            $table->date('passport_expiry')->nullable();
            $table->string('frequent_flyer_number', 60)->nullable();
            $table->string('ticket_number', 20)->nullable();
            $table->uuid('seat_id')->nullable();
            $table->string('seat_number', 6)->nullable();
            $table->string('boarding_group', 10)->nullable();
            $table->string('boarding_pass_code', 120)->nullable()->comment('BCBP / M1 string');
            $table->timestamp('checked_in_at')->nullable();
            $table->string('meal_preference', 60)->nullable();
            $table->text('special_assistance')->nullable();
            $table->json('contact')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('ticket_number');
            $table->index('last_name');
        });
    }

    private function createOrderAncillaries(): void
    {
        if (Schema::hasTable('flight_order_ancillaries')) {
            return;
        }

        Schema::create('flight_order_ancillaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('ancillary_id')->nullable();
            $table->uuid('passenger_id')->nullable();
            $table->string('type', 40);
            $table->string('name', 140);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('type');
        });
    }

    private function createStatusUpdates(): void
    {
        if (Schema::hasTable('flight_status_updates')) {
            return;
        }

        Schema::create('flight_status_updates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('flight_id');
            $table->date('travel_date');
            $table->string('status', 30)->default('scheduled')
                ->comment('scheduled, check_in_open, boarding, departed, in_air, landed, arrived, delayed, cancelled, diverted');
            $table->timestamp('scheduled_departure')->nullable();
            $table->timestamp('estimated_departure')->nullable();
            $table->timestamp('actual_departure')->nullable();
            $table->timestamp('scheduled_arrival')->nullable();
            $table->timestamp('estimated_arrival')->nullable();
            $table->timestamp('actual_arrival')->nullable();
            $table->unsignedSmallInteger('delay_minutes')->default(0);
            $table->string('gate', 10)->nullable();
            $table->string('terminal', 10)->nullable();
            $table->string('baggage_belt', 10)->nullable();
            $table->string('aircraft_registration', 20)->nullable();
            $table->text('message')->nullable();
            $table->boolean('notified')->default(false);
            $table->timestamps();

            $table->index(['flight_id', 'travel_date']);
            $table->index('status');
        });
    }

    // ── loyalty, waitlist, refunds ────────────────────────────────────────

    private function createLoyaltyAccounts(): void
    {
        if (Schema::hasTable('flight_loyalty_accounts')) {
            return;
        }

        Schema::create('flight_loyalty_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('airline_id')->nullable();
            $table->string('programme', 100)->default('EverythingNeed Miles');
            $table->string('membership_number', 40)->unique();
            $table->string('tier', 24)->default('blue')
                ->comment('blue, silver, gold, platinum');
            $table->unsignedInteger('miles_balance')->default(0);
            $table->unsignedInteger('lifetime_miles')->default(0);
            $table->unsignedInteger('status_credits')->default(0);
            $table->date('tier_expires_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('tier');
        });
    }

    private function createLoyaltyTransactions(): void
    {
        if (Schema::hasTable('flight_loyalty_transactions')) {
            return;
        }

        Schema::create('flight_loyalty_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->uuid('order_id')->nullable();
            $table->string('type', 20)->comment('earn, redeem, expire, adjust');
            $table->integer('miles')->default(0);
            $table->unsignedInteger('balance_after')->default(0);
            $table->string('description', 200)->nullable();
            $table->timestamps();

            $table->index('account_id');
            $table->index('type');
        });
    }

    private function createWaitlists(): void
    {
        if (Schema::hasTable('flight_waitlists')) {
            return;
        }

        Schema::create('flight_waitlists', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('flight_id');
            $table->date('travel_date');
            $table->string('cabin_class', 30)->default('economy');
            $table->unsignedSmallInteger('seats')->default(1);
            $table->string('status', 20)->default('waiting')
                ->comment('waiting, offered, booked, expired, cancelled');
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['flight_id', 'travel_date']);
            $table->index('user_id');
            $table->index('status');
        });
    }

    private function createRefunds(): void
    {
        if (Schema::hasTable('flight_refunds')) {
            return;
        }

        Schema::create('flight_refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('requested_by')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('reason', 40)->default('cancellation')
                ->comment('cancellation, schedule_change, duplicate, goodwill, refundable_fare');
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending')
                ->comment('pending, approved, processing, paid, rejected');
            $table->string('reference', 60)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('status');
        });
    }

    // ── helper ────────────────────────────────────────────────────────────

    private function addIndex(string $table, string $column): void
    {
        $name = "{$table}_{$column}_index";

        try {
            $exists = DB::table('pg_indexes')
                ->where('tablename', $table)
                ->where('indexname', $name)
                ->exists();

            if (! $exists && Schema::hasColumn($table, $column)) {
                Schema::table($table, function (Blueprint $blueprint) use ($column) {
                    $blueprint->index($column);
                });
            }
        } catch (\Throwable) {
            // Non-Postgres connections or restricted schemas: index is an
            // optimisation, never a reason to abort the migration.
        }
    }
};
