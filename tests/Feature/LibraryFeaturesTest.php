<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LibraryFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_member_and_opens_the_catalog(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'New Member',
            'email' => 'member@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('books.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'member@example.test', 'role' => 'user']);
    }

    public function test_catalog_search_filters_books_by_isbn_and_availability(): void
    {
        $available = Book::create(['title' => 'Searchable Novel', 'author' => 'A. Writer', 'isbn' => '111']);
        BookCopy::create(['book_id' => $available->id]);
        Book::create(['title' => 'Unavailable Novel', 'author' => 'B. Writer', 'isbn' => '222']);

        $this->get(route('books.index', ['search' => '111', 'availability' => 'available']))
            ->assertOk()
            ->assertSee('Searchable Novel')
            ->assertDontSee('Unavailable Novel');
    }

    public function test_staff_checkout_return_fine_and_reservation_queue_work(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'admin'])->save();
        $borrower = User::factory()->create();
        $waitingMember = User::factory()->create();
        $book = Book::create(['title' => 'Queued Book', 'author' => 'A. Writer']);
        $copy = BookCopy::create(['book_id' => $book->id]);
        $loan = Loan::create([
            'user_id' => $borrower->id,
            'book_copy_id' => $copy->id,
            'checked_out_by' => $staff->id,
            'due_at' => now()->addDays(14),
        ]);
        $copy->update(['status' => 'loaned']);
        $this->actingAs($waitingMember)->post(route('reservations.store', $book))->assertRedirect();
        $reservation = Reservation::firstOrFail();
        $this->assertSame('pending', $reservation->status);

        Carbon::setTestNow('2026-12-20 10:00:00');
        $this->actingAs($staff)->post(route('loans.return', $loan))->assertRedirect();
        $this->assertSame('ready', $reservation->fresh()->status);
        $this->assertSame('reserved', $copy->fresh()->status);
        $this->assertSame('2.50', $loan->fresh()->fine_amount);
        $this->assertSame('2026-12-15 10:00:00', $loan->fresh()->due_at->toDateTimeString());
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $waitingMember->id]);
        Carbon::setTestNow();
    }

    public function test_staff_can_fulfill_a_ready_reservation_at_checkout(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'admin'])->save();
        $member = User::factory()->create();
        $book = Book::create(['title' => 'Held Copy', 'author' => 'A. Writer']);
        $copy = BookCopy::create(['book_id' => $book->id, 'status' => 'reserved']);
        $reservation = Reservation::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'reserved_copy_id' => $copy->id,
            'status' => 'ready',
            'hold_expires_at' => now()->addDay(),
        ]);

        $this->actingAs($staff)->post(route('loans.store'), ['reservation_id' => $reservation->id])
            ->assertRedirect(route('loans.index'));

        $this->assertSame('fulfilled', $reservation->fresh()->status);
        $this->assertSame('loaned', $copy->fresh()->status);
        $this->assertDatabaseHas('loans', ['user_id' => $member->id, 'book_copy_id' => $copy->id]);
    }

    public function test_members_cannot_access_staff_inventory_or_checkout_routes(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('copies.index'))->assertForbidden();
        $this->actingAs($member)->get(route('loans.checkout'))->assertForbidden();
    }

    public function test_guest_is_redirected_and_regular_user_is_forbidden_on_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_access_admin_routes_but_admin_account_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->delete(route('members.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_admin_can_view_reports_and_staff_can_generate_copy_qr_code(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $book = Book::create(['title' => 'QR Book', 'author' => 'A. Writer']);
        $copy = BookCopy::create(['book_id' => $book->id]);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Physical copies');
        $this->get(route('copies.qr', $copy))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml')
            ->assertSee('<svg', false);
    }

    public function test_seeded_catalog_books_have_inventory_copies(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(Book::count(), BookCopy::count());
        $this->assertGreaterThan(0, BookCopy::count());
    }

    public function test_seeded_story_books_include_their_synopses(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(BookSeeder::class);

        $book = Book::where('title', 'My Fake Boyfriend Is a Billionaire')->firstOrFail();
        $this->assertStringContainsString('Ethan Villaraza', $book->description);
        $this->assertStringContainsString('Mikaela', $book->description);

        $hauntedLibrary = Book::where('title', 'The Haunted Library')->firstOrFail();
        $this->assertStringContainsString('night-shift job', $hauntedLibrary->description);
    }

    public function test_seeded_story_books_have_cover_art(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(BookSeeder::class);

        $titles = [
            'Noli Me Tangere',
            'Florante at Laura',
            'My Fake Boyfriend Is a Billionaire',
            "The Bad Boy's Secret Contract",
            "Dating My Brother's Best Friend",
            'The Last Dragon Heir',
            'Whispers in Room 13',
            'She Disappeared at Midnight',
            'Transfer Student from Another Galaxy',
            "The Mafia King's Innocent Wife",
            'Accidentally Married to the CEO',
            'The Girl Who Saw Ghosts',
            'Queen of the Cursed Kingdom',
            'Love Letters from 2050',
            'Campus Heartthrob vs. Campus Nerd',
            'The Silent Witness',
            "Reborn as the Villain's Daughter",
            'Summer in Siargao',
            'The Vampire Next Door',
            'Rules of Falling in Love',
            'The Haunted Library',
            "Don't Fall for the Mean Girl",
        ];

        foreach ($titles as $title) {
            $book = Book::where('title', $title)->firstOrFail();
            $this->assertStringStartsWith('covers/story-', $book->cover, $title.' is missing cover art.');
            $this->assertFileExists(storage_path('app/public/'.$book->cover));
        }
    }

    public function test_seeded_story_books_have_thirty_available_copies(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(BookSeeder::class);

        $titles = [
            'My Fake Boyfriend Is a Billionaire',
            "The Bad Boy's Secret Contract",
            "Dating My Brother's Best Friend",
            'The Last Dragon Heir',
            'Whispers in Room 13',
            'She Disappeared at Midnight',
            'Transfer Student from Another Galaxy',
            "The Mafia King's Innocent Wife",
            'Accidentally Married to the CEO',
            'The Girl Who Saw Ghosts',
            'Queen of the Cursed Kingdom',
            'Love Letters from 2050',
            'Campus Heartthrob vs. Campus Nerd',
            'The Silent Witness',
            "Reborn as the Villain's Daughter",
            'Summer in Siargao',
            'The Vampire Next Door',
            'Rules of Falling in Love',
            'The Haunted Library',
            "Don't Fall for the Mean Girl",
        ];

        foreach ($titles as $title) {
            $book = Book::where('title', $title)->firstOrFail();
            $this->assertSame(30, $book->copies()->count(), $title.' does not have 30 copies.');
            $this->assertSame(30, $book->copies()->where('status', 'available')->count(), $title.' does not have 30 available copies.');
        }
    }

    public function test_user_can_borrow_available_copy_once_and_cannot_reserve_it_again(): void
    {
        $user = User::factory()->create();
        $book = Book::create(['title' => 'Borrow Test', 'author' => 'A. Writer']);
        $copy = BookCopy::create(['book_id' => $book->id, 'status' => 'available']);

        $this->actingAs($user)->post(route('loans.borrow', $book))->assertRedirect(route('my.loans'));
        $this->assertDatabaseHas('loans', ['user_id' => $user->id, 'book_copy_id' => $copy->id, 'returned_at' => null]);
        $this->assertSame('loaned', $copy->fresh()->status);

        $this->actingAs($user)->post(route('loans.borrow', $book))
            ->assertSessionHasErrors('book');
    }

    public function test_user_cannot_view_another_users_reservations(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $book = Book::create(['title' => 'Private Reservation', 'author' => 'A. Writer']);
        $reservation = Reservation::create(['user_id' => $owner->id, 'book_id' => $book->id, 'status' => 'pending']);

        $this->actingAs($other)->post(route('reservations.cancel', $reservation))
            ->assertForbidden();
    }

    public function test_guest_catalog_is_public_and_admin_reservations_are_visible(): void
    {
        $book = Book::create(['title' => 'Public Catalog Book', 'author' => 'A. Writer']);
        $this->get(route('books.index'))->assertOk()->assertSee('Public Catalog Book');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get(route('reservations'))->assertOk();
    }

    public function test_delete_buttons_use_confirmation_component_and_shared_dialog(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $book = Book::create(['title' => 'Delete Confirmation Test', 'author' => 'A. Writer']);

        $this->actingAs($admin)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('js-confirm-delete', false)
            ->assertSee('confirm-delete-dialog', false);

        $this->actingAs($admin)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('data-delete-title="Delete Confirmation Test"', false)
            ->assertSee('Yes, delete', false);

        $this->actingAs($admin)
            ->get(route('categories.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('members.index'))
            ->assertOk();
    }

    public function test_admin_my_loans_shows_all_and_user_my_loans_is_private(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $jevelyn = User::factory()->create(['name' => 'Jevelyn']);
        $other = User::factory()->create(['name' => 'Other Member']);

        foreach ([
            'Noli Me Tangere',
            'Campus Heartthrob vs. Campus Nerd',
            "Dating My Brother's Best Friend",
        ] as $title) {
            $book = Book::create(['title' => $title, 'author' => 'Test Author']);
            $copy = BookCopy::create(['book_id' => $book->id, 'status' => 'loaned']);
            Loan::create([
                'user_id' => $jevelyn->id,
                'book_copy_id' => $copy->id,
                'checked_out_by' => $admin->id,
                'due_at' => now()->addDays(7),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('my.loans'))
            ->assertOk()
            ->assertSee('All loans')
            ->assertSee('Jevelyn')
            ->assertSee('Noli Me Tangere')
            ->assertSee('Campus Heartthrob vs. Campus Nerd')
            ->assertSee("Dating My Brother's Best Friend");

        $this->actingAs($admin)
            ->get(route('loans.index'))
            ->assertOk()
            ->assertSee('All loans');

        $this->actingAs($other)
            ->get(route('loans.index'))
            ->assertForbidden();

        $this->actingAs($jevelyn)
            ->get(route('my.loans'))
            ->assertOk()
            ->assertSee('My loans')
            ->assertSee('Noli Me Tangere')
            ->assertDontSee('All loans');
    }

    public function test_admin_inventory_can_filter_update_location_and_print_labels(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $book = Book::create(['title' => 'Inventory Test', 'author' => 'A. Writer']);
        $copy = BookCopy::create(['book_id' => $book->id, 'barcode' => 'LIBTEST001', 'status' => 'available']);

        $this->actingAs($admin)
            ->get(route('copies.book', $book))
            ->assertOk()
            ->assertSee('LIBTEST001')
            ->assertSee('Available');

        $this->actingAs($admin)
            ->patch(route('copies.update', $copy), ['status' => 'damaged'])
            ->assertRedirect();
        $this->assertSame('damaged', $copy->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('copies.update', $copy), ['location' => 'Shelf A-3'])
            ->assertRedirect();
        $this->assertSame('Shelf A-3', $copy->fresh()->location);

        $this->actingAs($admin)
            ->get(route('copies.book', ['book' => $book, 'status' => 'damaged']))
            ->assertOk()
            ->assertSee('LIBTEST001');

        $this->actingAs($admin)
            ->get(route('copies.print', $copy))
            ->assertOk()
            ->assertSee('LIBTEST001');

        $this->actingAs($admin)
            ->get(route('copies.print-all', $book))
            ->assertOk()
            ->assertSee('Print all');
    }

    public function test_regular_user_cannot_open_book_inventory_or_change_copy_status(): void
    {
        $user = User::factory()->create();
        $book = Book::create(['title' => 'Private Inventory', 'author' => 'A. Writer']);
        $copy = BookCopy::create(['book_id' => $book->id, 'status' => 'available']);

        $this->actingAs($user)
            ->get(route('copies.book', $book))
            ->assertForbidden();
        $this->actingAs($user)
            ->patch(route('copies.update', $copy), ['status' => 'lost'])
            ->assertForbidden();
    }
}
