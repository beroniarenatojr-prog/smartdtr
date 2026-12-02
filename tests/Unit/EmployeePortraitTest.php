<?php

namespace Tests\Unit;

use App\Support\EmployeePortrait;
use PHPUnit\Framework\TestCase;

class EmployeePortraitTest extends TestCase
{
    public function test_recorded_sex_is_used_before_the_name(): void
    {
        $this->assertSame('female', EmployeePortrait::sex('Female', 'Juan Dela Cruz'));
        $this->assertSame('male', EmployeePortrait::sex('male', 'Maria Santos'));
    }

    public function test_name_picks_the_male_or_female_portrait(): void
    {
        $this->assertSame('male', EmployeePortrait::sex(null, 'Juan Dela Cruz'));
        $this->assertSame('male', EmployeePortrait::sex(null, 'Kenneth Ramos'));
        $this->assertSame('female', EmployeePortrait::sex(null, 'Maria Santos'));
        $this->assertSame('female', EmployeePortrait::sex(null, 'Bernadeth A Delos Santos'));
        $this->assertSame('female', EmployeePortrait::sex(null, 'Florence Pacano'));
        $this->assertSame('female', EmployeePortrait::sex(null, 'Judyann Talana'));
    }
}
