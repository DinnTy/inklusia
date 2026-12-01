<?php

namespace Tests\Unit;

use App\Support\AchievementLevel;
use App\Support\EducationLevel;
use App\Support\ProgressChart;
use PHPUnit\Framework\TestCase;

class ProgressChartTest extends TestCase
{
    public function test_empty_chart_has_no_data(): void
    {
        $chart = ProgressChart::build(collect(), collect());
        $this->assertFalse($chart['hasData']);
        $this->assertSame([], $chart['labels']);
    }

    public function test_labels_are_human_friendly(): void
    {
        $this->assertSame('SD / MI', EducationLevel::label('sd'));
        $this->assertSame('Berkembang sesuai harapan', AchievementLevel::label(3));
        $this->assertSame('-', AchievementLevel::label(9));
    }
}
