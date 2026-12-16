<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\Persistence\Db;

/**
 * Disposition list view model formerly inline in {@see DispositionController::listeAction()}.
 * Transitional beside {@see DayBoard} until the disposition edge sits under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ExcessiveMethodLength")
 */
final class DispositionList
{
    /**
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     row: array<string, mixed>|null,
     *     people: list<array<string, mixed>>,
     *     rooms: list<array<string, mixed>>,
     *     prod: list<array<string, mixed>>,
     *     props: list<array<string, mixed>>,
     *     slots: list<array<string, mixed>>,
     *     roles: list<array<string, mixed>>,
     *     holds: list<array<string, mixed>>,
     *     warn: list<string>,
     *     auxiliaries: list<array<string, mixed>>,
     *     ensemble: list<string>,
     *     published: bool
     * }
     */
    public function load(PDO $d, string $day, int $id): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = (new Db())->q($d, 'SELECT r.*,x.name AS room_name FROM rehearsal r JOIN room x ON x.id=r.room WHERE r.day=? ORDER BY r.start,r.id', [$day])->fetchAll();
        $row = $id ? (new Db())->one($d, 'SELECT * FROM rehearsal WHERE id=?', [$id]) : null;
        /** @var list<array<string, mixed>> $people */
        $people = (new Db())->q($d, 'SELECT id,name FROM person ORDER BY name')->fetchAll();
        /** @var list<array<string, mixed>> $rooms */
        $rooms = (new Db())->q($d, 'SELECT id,name FROM room ORDER BY id')->fetchAll();
        /** @var list<array<string, mixed>> $prod */
        $prod = (new Db())->q($d, 'SELECT id,name FROM production ORDER BY id')->fetchAll();
        /** @var list<array<string, mixed>> $props */
        $props = (new Db())->q($d, 'SELECT id,name FROM prop ORDER BY id')->fetchAll();
        $slots = $row ? $this->slotsMitMemberNames($d, $row) : [];
        /** @var list<array<string, mixed>> $roles */
        $roles = $row ? (new Db())->q($d, 'SELECT id,name FROM role WHERE production=?', [$row['production']])->fetchAll() : [];
        /** @var list<array<string, mixed>> $holds */
        $holds = (new Db())->q($d, 'SELECT DISTINCT g.rehearsal,g.person,p.name,r.title FROM guest_hold g JOIN person p ON p.id=g.person
            JOIN rehearsal r ON r.id=g.rehearsal WHERE r.day=? AND release IS NULL', [$day])->fetchAll();
        $warn = (new DispositionPausen())->pausen($d, $day);
        /** @var list<array<string, mixed>> $auxiliaries */
        $auxiliaries = (new Db())->q(
            $d,
            'SELECT a.*,p.name FROM auxiliary a JOIN person p ON p.id=a.person WHERE a.day=? ORDER BY a.start',
            [$day],
        )->fetchAll();
        /** @var list<string> $ensemble */
        $ensemble = (new Db())->q(
            $d,
            'SELECT p.name FROM member m JOIN person p ON p.id=m.person WHERE m.troupe=1 ORDER BY p.name',
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'rows' => $rows,
            'row' => $row,
            'people' => $people,
            'rooms' => $rooms,
            'prod' => $prod,
            'props' => $props,
            'slots' => $slots,
            'roles' => $roles,
            'holds' => $holds,
            'warn' => $warn,
            'auxiliaries' => $auxiliaries,
            'ensemble' => $ensemble,
            'published' => (bool) (new Db())->one($d, 'SELECT 1 FROM publication WHERE day=?', [$day]),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return list<array<string, mixed>>
     */
    private function slotsMitMemberNames(PDO $d, array $row): array
    {
        /** @var list<array<string, mixed>> $slots */
        $slots = (new Db())->q(
            $d,
            "SELECT s.*, coalesce(r.name,p.name,'Ensemble ' || s.troupe) AS label FROM slot s
            LEFT JOIN role r ON r.id=s.role LEFT JOIN person p ON p.id=s.person WHERE s.rehearsal=? ORDER BY s.id",
            [$row['id']],
        )->fetchAll();
        foreach ($slots as &$s) {
            $s['member_names'] = $s['troupe']
                ? array_map(static function (int|string $id) use ($d) {
                    return (new DispositionLookups())->personName($d, $id);
                }, (new DispositionHelpers())->aufruf($d, $s))
                : [];
        }
        unset($s);

        return $slots;
    }
}
