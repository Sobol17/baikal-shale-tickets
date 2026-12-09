<?php

use App\Modules\Excursions\Models\Excursion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function bookingPayload(Excursion $excursion, ?string $date = null, int $adultTickets = 1, int $childTickets = 1): array
{
    $seatsCount = $adultTickets + $childTickets;
    $companions = [];

    for ($index = 1; $index < $seatsCount; $index++) {
        $companions[] = [
            'last_name' => 'Petrov',
            'first_name' => 'Guest '.$index,
        ];
    }

    return [
        'excursion_id' => $excursion->id,
        'excursion_date' => $date ?? today()->addDay()->toDateString(),
        'adult_tickets_count' => $adultTickets,
        'child_tickets_count' => $childTickets,
        'companions' => $companions,
        'customer_last_name' => 'Petrov',
        'customer_first_name' => 'Ivan',
        'customer_middle_name' => '',
        'customer_email' => 'ivan@example.com',
        'customer_phone' => '+79990000000',
        'terms_accepted' => '1',
    ];
}
