<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionPausen;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionPausen::class)]
final class DispositionPausenTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-pausen-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 0, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testPausenOnQuietDayReturnsEmpty(): void
    {
        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testWarnsWhenGapBetweenRoleBlocksUnderThirtyMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');

        $this->assertSame(
            ['Akteur hat vor 11:15 keine durchgehende Pause von 30 Minuten.'],
            $warn,
        );
    }

    public function testGapOfExactlyThirtyMinutesDoesNotWarn(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:30', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testGapOfTwentyNineMinutesWarns(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:29', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $this->assertSame(
            ['Akteur hat vor 11:29 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testAuxiliaryAloneWidensPauseAcrossGap(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:00', '11:30', 'Maske'],
        );

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testMaskWindowAloneWidensPauseAcrossGap(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,60)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:30', '13:30', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (2,?,?,0,0)', ['1', 1]);

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testMaskWindowAndAuxiliaryWidenPause(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,20)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)', ['1', 1]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:10', '11:30', 'Maske'],
        );

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');

        $this->assertSame([], $warn);
    }

    public function testSkipsWindowsOutsideDayBoundary(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vortag', 1, '2026-11-15', '22:00', '23:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testIncludesOvernightWindowCrossingIntoDay(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Nacht', 1, '2026-11-15', '23:30', '00:30', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Morgen', 1, '2026-11-16', '00:40', '01:10', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $this->assertSame(
            ['Akteur hat vor 00:40 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testContinuesAfterSkippingOutOfDayWindow(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vortag', 1, '2026-11-15', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (3,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:10', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (3,?,?,0,0)', ['1', 2]);

        $this->assertSame(
            ['Akteur hat vor 11:10 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testWarnsForEachPersonWithTightGap(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Zweite', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['2', 3]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['2', 3]);

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');
        sort($warn);

        $this->assertSame(
            [
                'Akteur hat vor 11:15 keine durchgehende Pause von 30 Minuten.',
                'Zweite hat vor 11:15 keine durchgehende Pause von 30 Minuten.',
            ],
            $warn,
        );
    }

    public function testAuxiliaryForOtherPersonDoesNotWiden(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [3, '2026-11-16', '11:00', '11:20', 'Maske'],
        );

        $this->assertSame(
            ['Akteur hat vor 11:15 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testLaterNonOverlappingAuxiliaryDoesNotClearShortGapWarn(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        // After the second block — must not count as filling the 15-minute gap (kills && → ||).
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '12:30', '13:00', 'Maske'],
        );

        $this->assertSame(
            ['Akteur hat vor 11:15 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testFullGapCoveringAuxiliaryStartingAtGapStillWarns(): void
    {
        // Aux starts at gap start and covers it entirely → 0 free minutes must warn.
        // Kills overlap `$t[1] > $a` → `$t[0] > $a` (skips aux when t[0] == a, treats 60 min as free).
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:00', '12:00', 'Maske'],
        );

        $this->assertSame(
            ['Akteur hat vor 12:00 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testAuxiliaryStartingBeforeGapLeavingUnderThirtyWarns(): void
    {
        // Aux starts before gap end-of-block and leaves only 25 free minutes → must warn.
        // Same `$t[1] → $t[0]` mutant: t[0] < a so `$t[0] > $a` skips the aux.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:45', '12:45', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '10:50', '11:20', 'Maske'],
        );

        $this->assertSame(
            ['Akteur hat vor 11:45 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testMidGapAuxiliaryThatSplitsBelowThirtyWarns(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:20', '11:40', 'Maske'],
        );

        $this->assertSame(
            ['Akteur hat vor 12:00 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testUnsortedAuxiliaryWindowsAreOrderedBeforeGapCheck(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        // Insert later window first so unsorted processing would mis-measure the free stretch.
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:40', '11:50', 'Maske'],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:10', '11:20', 'Kostümanprobe'],
        );

        $this->assertSame(
            ['Akteur hat vor 12:00 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testWindowEndingExactlyAtDayStartIsSkipped(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vortag', 1, '2026-11-15', '23:00', '00:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '00:10', '00:40', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        // End of overnight block sits exactly on day start (skipped); only the in-day block remains → no gap warn.
        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testWindowStartingExactlyAtNextMidnightIsSkipped(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '22:00', '23:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Folgetag', 1, '2026-11-17', '00:00', '01:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testMaskMidGapThatSplitsBelowThirtyWarns(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,50)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        // Mask attaches before this role start (12:00-50=11:10 → 12:00), leaving only 10 minutes free before it.
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (2,?,?,0,0)', ['1', 1]);

        $this->assertSame(
            ['Akteur hat vor 12:00 keine durchgehende Pause von 30 Minuten.'],
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
        );
    }

    public function testRoleBlocksAreSortedBeforeGapCheck(): void
    {
        // Later block gets the lower rehearsal id so unsorted p would reverse chronological order.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }
}
