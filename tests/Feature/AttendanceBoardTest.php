<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Personnel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_links_to_the_attendance_board(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('See who timed in')
            ->assertSee(route('attendance.board'), false)
            ->assertDontSee('>Who Timed In</a>', false);
    }

    public function test_board_shows_employees_as_folders_with_today_status(): void
    {
        $present = Personnel::create([
            'name' => 'Juan Dela Cruz',
            'role' => 'Teacher',
            'is_active' => true,
        ]);
        Personnel::create([
            'name' => 'Maria Santos',
            'role' => 'Non-Teaching',
            'is_active' => true,
        ]);
        Personnel::create([
            'name' => 'Hidden Person',
            'role' => 'Teacher',
            'is_active' => false,
        ]);

        Attendance::create([
            'personnel_id' => $present->id,
            'date' => now()->toDateString(),
            'time_in' => '07:32:00',
            'time_out' => '16:45:00',
            'status' => 'Present',
            'updated_at' => now(),
        ]);

        $this->get(route('attendance.board'))
            ->assertOk()
            ->assertSee('Search employee')
            ->assertSee('Live attendance')
            ->assertSee('Juan Dela Cruz')
            ->assertSee('Maria Santos')
            ->assertSee('Timed in')
            ->assertSee('7:32 AM')
            ->assertSee('4:45 PM')
            ->assertSee('Time in')
            ->assertSee('Time out')
            ->assertSee('Not yet')
            ->assertSee('landing-circuit', false)
            ->assertSee('portrait-male.png', false)
            ->assertSee('portrait-female.png', false)
            ->assertDontSee('Hidden Person')
            ->assertDontSee('<table', false);
    }
}
